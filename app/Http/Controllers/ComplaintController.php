<?php

namespace App\Http\Controllers;

use App\Http\Requests\ResolveComplaintRequest;
use App\Http\Requests\StoreComplaintRequest;
use App\Http\Requests\StoreComplaintUpdateRequest;
use App\Http\Requests\UpdateComplaintRequest;
use App\Http\Requests\UpdateComplaintStatusRequest;
use App\Models\Barangay;
use App\Models\Complaint;
use App\Models\ComplaintUpdate;
use App\Models\Farmer;
use App\Models\User;
use App\Services\ComplaintReferenceGenerator;
use App\Support\ComplaintStatus;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class ComplaintController extends Controller
{
    // ── Dashboard + searchable complaint list ────────
    public function index(Request $request)
    {
        $search = $request->input('search');
        $status = $request->input('status');
        $category = $request->input('category');
        $dateFrom = $request->input('date_from');
        $dateTo = $request->input('date_to');

        // A start date after the end date can never match; surface it instead
        // of quietly returning an empty list. ISO `Y-m-d` strings compare
        // correctly as plain strings.
        if ($dateFrom && $dateTo && $dateFrom > $dateTo) {
            return redirect()
                ->route('complaints.index', $request->except(['date_from', 'date_to']))
                ->with('error', 'The Date From cannot be later than the Date To.');
        }

        // "Others" also matches the legacy singular "Other" value so records
        // captured before this change stay reachable through the filter.
        $categoryFilter = Complaint::isOtherCategory($category)
            ? [Complaint::CATEGORY_OTHER, Complaint::CATEGORY_OTHER_LEGACY]
            : null;

        $complaints = Complaint::with([
            'farmer' => fn ($q) => $q->withTrashed(),
            'barangay',
            'assignedTo',
            'reportedBy',
        ])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('reference_number', 'like', "%{$search}%")
                        ->orWhere('complainant_name', 'like', "%{$search}%")
                        ->orWhere('complainant_rsbsa_number', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%")
                        ->orWhereHas('farmer', function ($f) use ($search) {
                            $f->where('first_name', 'like', "%{$search}%")
                                ->orWhere('last_name', 'like', "%{$search}%")
                                ->orWhere('rsbsa_number', 'like', "%{$search}%");
                        });
                });
            })
            ->when($status, fn ($q) => $q->where('status', $status))
            ->when($categoryFilter, fn ($q) => $q->whereIn('category', $categoryFilter))
            ->when(! $categoryFilter && $category, fn ($q) => $q->where('category', $category))
            ->when($dateFrom, fn ($q) => $q->whereDate('reported_at', '>=', $dateFrom))
            // whereDate() compares the date portion, so the whole end day is
            // always included even though reported_at is a datetime.
            ->when($dateTo, fn ($q) => $q->whereDate('reported_at', '<=', $dateTo))
            ->latest('reported_at')
            ->paginate(15)
            ->withQueryString();

        // Real counts straight from the database (never hardcoded).
        $counts = Complaint::query()
            ->selectRaw('status, count(*) as aggregate')
            ->groupBy('status')
            ->pluck('aggregate', 'status');

        $metrics = [
            'total' => (int) $counts->sum(),
            'pending' => (int) ($counts['Pending'] ?? 0),
            'under_verification' => (int) ($counts['Under Verification'] ?? 0),
            'under_investigation' => (int) ($counts['Under Investigation'] ?? 0),
            'resolved' => (int) ($counts['Resolved'] ?? 0),
            'referred' => (int) ($counts['Referred'] ?? 0),
            'closed' => (int) ($counts['Closed'] ?? 0),
        ];

        return view('complaints.index', compact(
            'complaints',
            'metrics',
            'search',
            'status',
            'category',
            'dateFrom',
            'dateTo',
        ));
    }

    // ── Show registration form ───────────────────────
    public function create(Request $request)
    {
        $barangays = Barangay::orderBy('name')->get();
        $staff = User::orderBy('name')->get();
        $referencePreview = app(ComplaintReferenceGenerator::class)->preview();

        $selectedFarmer = $request->input('farmer_id')
            ? Farmer::with('barangay')->find($request->input('farmer_id'))
            : null;

        return view('complaints.create', compact(
            'barangays',
            'staff',
            'referencePreview',
            'selectedFarmer',
        ));
    }

    // ── JSON: farmer verification + intervention history ──
    // Declared before the resource show route so it is not swallowed.
    public function lookupFarmer(Request $request)
    {
        $farmer = Farmer::with('barangay')->find((int) $request->query('farmer_id'));

        if (! $farmer) {
            return response()->json(['found' => false], 404);
        }

        $interventions = $farmer->interventions()
            ->with('agency')
            ->orderByDesc('distribution_date')
            ->get();

        return response()->json([
            'found' => true,
            'farmer' => [
                'id' => $farmer->id,
                'name' => $farmer->full_name,
                'rsbsa_number' => $farmer->rsbsa_number,
                'barangay' => $farmer->barangay->name ?? null,
                'barangay_id' => $farmer->barangay_id,
                'contact_number' => $farmer->contact_number,
                'sex' => $farmer->sex,
                'farm_area' => $farmer->farm_area,
                'farm_location' => $farmer->farm_location,
                'is_duplicate' => $farmer->is_duplicate,
            ],
            'verified' => true,
            'interventions' => [
                'total' => $interventions->count(),
                'items' => $interventions->map(fn ($i) => [
                    'type' => $i->type,
                    'agency' => $i->agency->abbreviation ?? $i->agency->name ?? '—',
                    'funding_source' => $i->funding_source,
                    'distribution_date' => $i->distribution_date?->format('M d, Y'),
                    'season' => $i->season,
                    'description' => $i->description,
                ])->values(),
            ],
        ]);
    }

    // ── Store a new complaint ────────────────────────
    public function store(StoreComplaintRequest $request)
    {
        $data = $request->validated();

        $farmer = ! empty($data['farmer_id'])
            ? Farmer::with('barangay')->find($data['farmer_id'])
            : null;

        $complaint = DB::transaction(function () use ($data, $farmer) {
            $attributes = [
                'farmer_id' => $farmer?->id,
                // When a registered farmer is selected their record is the
                // authoritative source: a tampered display name or RSBSA in
                // the request can never re-point the complaint at another
                // farmer or store invented details.
                'complainant_name' => $farmer
                    ? $farmer->full_name
                    : ($data['complainant_name'] ?? ''),
                'complainant_rsbsa_number' => $farmer
                    ? $farmer->rsbsa_number
                    : ($data['complainant_rsbsa_number'] ?? null),
                'barangay_id' => $data['barangay_id'] ?? $farmer?->barangay_id,
                'contact_number' => $data['contact_number'] ?? $farmer?->contact_number,
                'category' => $data['category'],
                // The free-text specification is only meaningful for Others.
                'category_other' => $data['category'] === Complaint::CATEGORY_OTHER
                    ? ($data['category_other'] ?? null)
                    : null,
                'description' => $data['description'],
                'remarks' => $data['remarks'] ?? null,
                'reported_at' => $data['reported_at'],
                'reported_by' => auth()->id(),
                'assigned_to' => $data['assigned_to'] ?? null,
                'status' => $data['status'],
                'verification_status' => $farmer ? 'Verified' : 'Unverified',
                'verified_by' => $farmer ? auth()->id() : null,
                'verified_at' => $farmer ? now() : null,
            ];

            if (! empty($data['assigned_to'])) {
                $attributes['investigator_assigned_at'] = now();
            }

            $complaint = app(ComplaintReferenceGenerator::class)->allocate($attributes);

            $this->logUpdate($complaint, [
                'type' => 'status_change',
                'status_from' => null,
                'status_to' => $complaint->status,
                'notes' => 'Complaint registered.',
                'occurred_at' => $complaint->reported_at ?? now(),
            ]);

            if ($farmer) {
                $this->logUpdate($complaint, [
                    'type' => 'verification',
                    'notes' => 'Complainant matched to registered farmer '.$farmer->full_name.'.',
                    'occurred_at' => now(),
                ]);
            }

            if ($complaint->assigned_to) {
                $this->logUpdate($complaint, [
                    'type' => 'assignment',
                    'notes' => 'Assigned to '.($complaint->assignedTo->name ?? 'staff').'.',
                    'occurred_at' => now(),
                ]);
            }

            return $complaint;
        });

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Complaint '.$complaint->reference_number.' recorded successfully.');
    }

    // ── Show a complaint (details + history) ─────────
    public function show(Complaint $complaint)
    {
        $complaint->load([
            'farmer' => fn ($q) => $q->withTrashed()->with('barangay'),
            'barangay',
            'reportedBy',
            'assignedTo',
            'verifiedBy',
            'updates.user',
        ]);

        $interventions = $complaint->farmer
            ? $complaint->farmer->interventions()->with('agency')
                ->orderByDesc('distribution_date')->get()
            : collect();

        $staff = User::orderBy('name')->get();

        return view('complaints.show', compact(
            'complaint',
            'interventions',
            'staff',
        ));
    }

    // ── Show edit form ───────────────────────────────
    public function edit(Complaint $complaint)
    {
        $barangays = Barangay::orderBy('name')->get();
        $staff = User::orderBy('name')->get();
        $complaint->load([
            'farmer' => fn ($q) => $q->withTrashed()->with('barangay'),
        ]);

        return view('complaints.edit', compact(
            'complaint',
            'barangays',
            'staff',
        ));
    }

    // ── Update complaint details ─────────────────────
    public function update(UpdateComplaintRequest $request, Complaint $complaint)
    {
        $data = $request->validated();

        // If a registered farmer is (re)linked through the update, their
        // record stays authoritative for the identity fields.
        $farmer = ! empty($data['farmer_id'])
            ? Farmer::with('barangay')->find($data['farmer_id'])
            : null;

        if ($farmer) {
            $data['complainant_name'] = $farmer->full_name;
            $data['complainant_rsbsa_number'] = $farmer->rsbsa_number;
        }

        // The free-text specification only applies to the Others category;
        // switching away from Others clears any previously saved value.
        $data['category_other'] = $data['category'] === Complaint::CATEGORY_OTHER
            ? ($data['category_other'] ?? null)
            : null;

        $complaint->update($data);

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Complaint details updated.');
    }

    // ── Assign / reassign an investigator ────────────
    public function assign(Request $request, Complaint $complaint)
    {
        $data = $request->validate([
            'assigned_to' => ['required', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ]);

        DB::transaction(function () use ($complaint, $data) {
            $complaint->update([
                'assigned_to' => $data['assigned_to'],
                'investigator_assigned_at' => now(),
            ]);

            $name = User::find($data['assigned_to'])?->name ?? 'staff';

            $this->logUpdate($complaint, [
                'type' => 'assignment',
                'notes' => trim('Assigned to '.$name.'. '.($data['notes'] ?? '')),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Investigator assigned.');
    }

    // ── Append an investigation update ───────────────
    public function storeUpdate(StoreComplaintUpdateRequest $request, Complaint $complaint)
    {
        $data = $request->validated();

        $this->logUpdate($complaint, [
            'type' => $data['type'],
            'notes' => $data['notes'],
            'occurred_at' => $data['occurred_at'] ?? now(),
        ]);

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Case update recorded.');
    }

    // ── Verify the complainant against the registry ──
    public function verify(Request $request, Complaint $complaint)
    {
        if ($complaint->isVerified()) {
            return redirect()
                ->route('complaints.show', $complaint)
                ->with('info', 'This complaint is already verified.');
        }

        $data = $request->validate([
            'farmer_id' => ['nullable', 'exists:farmers,id'],
        ]);

        $farmerId = $data['farmer_id'] ?? $complaint->farmer_id;

        if (! $farmerId) {
            // Never falsely mark a complaint as verified without a real match.
            throw ValidationException::withMessages([
                'farmer_id' => 'Select a registered farmer to verify this complaint.',
            ]);
        }

        $farmer = Farmer::findOrFail($farmerId);

        DB::transaction(function () use ($complaint, $farmer) {
            $complaint->update([
                'farmer_id' => $farmer->id,
                'complainant_name' => $complaint->complainant_name ?: $farmer->full_name,
                'complainant_rsbsa_number' => $complaint->complainant_rsbsa_number ?: $farmer->rsbsa_number,
                'barangay_id' => $complaint->barangay_id ?: $farmer->barangay_id,
                'contact_number' => $complaint->contact_number ?: $farmer->contact_number,
                'verification_status' => 'Verified',
                'verified_by' => auth()->id(),
                'verified_at' => now(),
            ]);

            $this->logUpdate($complaint, [
                'type' => 'verification',
                'notes' => 'Complainant verified against farmer record '.$farmer->full_name.'.',
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Complainant verified against the farmer registry.');
    }

    // ── Non-terminal status change ───────────────────
    public function updateStatus(UpdateComplaintStatusRequest $request, Complaint $complaint)
    {
        $data = $request->validated();

        $this->transition($complaint, $data['status'], $data['remarks']);

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Case status updated to '.$data['status'].'.');
    }

    // ── Resolution / referral / closure ──────────────
    public function resolve(ResolveComplaintRequest $request, Complaint $complaint)
    {
        $data = $request->validated();

        if (! ComplaintStatus::canTransition((string) $complaint->status, $data['status'])) {
            throw ValidationException::withMessages([
                'status' => 'The case cannot move from '
                    .$complaint->status.' to '.$data['status'].'.',
            ]);
        }

        DB::transaction(function () use ($complaint, $data) {
            $from = (string) $complaint->status;

            $complaint->update([
                'status' => $data['status'],
                'resolution' => $data['resolution'] ?? $complaint->resolution,
                'resolution_date' => $data['resolution_date'] ?? null,
                'resolution_remarks' => $data['resolution_remarks'] ?? null,
                'referral_destination' => $data['referral_destination'] ?? null,
                'referral_reason' => $data['referral_reason'] ?? null,
            ]);

            $notes = 'Status changed from '.$from
                .' to '.$data['status'].'. '.($data['resolution_remarks'] ?? '');

            $this->logUpdate($complaint, [
                'type' => 'status_change',
                'status_from' => $from,
                'status_to' => $data['status'],
                'notes' => trim($notes),
                'occurred_at' => now(),
            ]);

            $this->logUpdate($complaint, [
                'type' => 'resolution',
                'notes' => $data['resolution'] ?? ('Case marked '.$data['status'].'.'),
                'occurred_at' => now(),
            ]);
        });

        return redirect()
            ->route('complaints.show', $complaint)
            ->with('success', 'Case marked as '.$data['status'].'.');
    }

    // ── Admin-only archive (soft delete) ─────────────
    public function destroy(Complaint $complaint)
    {
        $complaint->delete();

        return redirect()
            ->route('complaints.index')
            ->with('success', 'Complaint archived.');
    }

    // ── Helpers ──────────────────────────────────────

    /**
     * Validate the requested transition and, if allowed, persist it and append
     * an immutable status-change history row.
     */
    private function transition(Complaint $complaint, string $to, string $remarks): void
    {
        if (! in_array($to, ComplaintStatus::all(), true)) {
            throw ValidationException::withMessages([
                'status' => 'Unknown case status.',
            ]);
        }

        if (! ComplaintStatus::canTransition((string) $complaint->status, $to)) {
            throw ValidationException::withMessages([
                'status' => 'The case cannot move from '
                    .$complaint->status.' to '.$to.'.',
            ]);
        }

        DB::transaction(function () use ($complaint, $to, $remarks) {
            $from = (string) $complaint->status;

            $complaint->update(['status' => $to]);

            $this->logUpdate($complaint, [
                'type' => 'status_change',
                'status_from' => $from,
                'status_to' => $to,
                'notes' => $remarks,
                'occurred_at' => now(),
            ]);
        });
    }

    /**
     * Append an entry to the complaint's history. Rows are never modified.
     */
    private function logUpdate(Complaint $complaint, array $attributes): ComplaintUpdate
    {
        return $complaint->updates()->create($attributes + [
            'user_id' => auth()->id(),
        ]);
    }
}
