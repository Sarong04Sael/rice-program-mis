<?php

namespace App\Http\Controllers;

use App\Models\Farmer;
use App\Models\Program;
use App\Models\SystemLog;
use App\Support\DashboardCache;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TrashController extends Controller
{
    /**
     * How long the Undo toast stays live after a farmer is moved to the Trash.
     * Expiry only dismisses the notification — the record is never deleted, it
     * just remains in the Trash for the scheduled 30-day window.
     */
    private const UNDO_WINDOW_SECONDS = 10;

    /**
     * Unified Trash page. Defaults to farmers for backward compatibility.
     */
    public function index(Request $request)
    {
        $type = $request->input('type', 'farmers');
        $search = trim((string) $request->input('search', $request->input('q', '')));

        if ($type === 'programs') {
            $trashedPrograms = Program::onlyTrashed()
                ->with(['creator', 'deletedBy'])
                ->when($search !== '', function ($query) use ($search) {
                    $like = '%'.$search.'%';
                    $query->where(function ($sub) use ($like) {
                        $sub->where('name', 'like', $like)
                            ->orWhere('description', 'like', $like);
                    });
                })
                ->withCount([
                    'worksheets as worksheets_count',
                    'records',
                    'beneficiaries',
                ])
                ->latest('deleted_at')
                ->paginate(15)
                ->withQueryString();

            $this->logView('Viewed Program Trash.', 'Viewed trashed programs list.');

            return view('trash.programs', compact('trashedPrograms', 'search', 'type'));
        }

        $trashedFarmers = Farmer::onlyTrashed()
            ->with('barangay')
            ->when($search, function ($q) use ($search) {
                $q->where(function ($query) use ($search) {
                    $query->where('first_name', 'like', "%{$search}%")
                        ->orWhere('last_name', 'like', "%{$search}%")
                        ->orWhere('rsbsa_number', 'like', "%{$search}%");
                });
            })
            ->withCount([
                'interventions',
                'complaints as complaints_count' => fn ($q) => $q->withTrashed(),
            ])
            ->latest('deleted_at')
            ->paginate(15)
            ->withQueryString();

        return view('trash.index', compact('trashedFarmers', 'search', 'type'));
    }

    /**
     * Return a trashed farmer to the active registry.
     *
     * Restoring is refused if the RSBSA number now collides with an active
     * record. The unique index on farmers.rsbsa_number already guarantees this
     * cannot happen under the current schema, but edits made outside the
     * application would otherwise be able to corrupt the registry.
     */
    public function restore(Request $request, int $farmer): RedirectResponse
    {
        $farmer = Farmer::onlyTrashed()->findOrFail($farmer);

        $conflict = $farmer->rsbsa_number
            && Farmer::where('rsbsa_number', $farmer->rsbsa_number)
                ->whereKeyNot($farmer->id)
                ->exists();

        if ($conflict) {
            return redirect()
                ->route('trash.index')
                ->with(
                    'error',
                    'Cannot restore "'.$farmer->full_name.'": the RSBSA number is already in use by an active record.'
                );
        }

        $farmer->restore();

        DashboardCache::invalidate();

        return redirect()
            ->route('trash.index')
            ->with('success', 'Farmer record "'.$farmer->full_name.'" restored to the registry.');
    }

    /**
     * Permanently delete a trashed farmer.
     *
     * Intervention records no longer block deletion: they are historical and
     * the foreign key keeps them by setting farmer_id to NULL. Complaints still
     * block deletion so their historian link can be reviewed first.
     */
    public function forceDelete(Request $request, int $farmer): RedirectResponse
    {
        $farmer = Farmer::onlyTrashed()->findOrFail($farmer)
            ->loadCount([
                'complaints as complaints_count' => fn ($q) => $q->withTrashed(),
            ]);

        if ($farmer->complaints_count > 0) {
            return redirect()
                ->route('trash.index')
                ->with(
                    'error',
                    'Cannot permanently delete "'.$farmer->full_name
                        .'": the record still has '.$farmer->complaints_count
                        .' complaint record(s). Handle those complaints first.'
                );
        }

        $farmer->forceDelete();

        DashboardCache::invalidate();

        return redirect()
            ->route('trash.index')
            ->with('success', 'Farmer record "'.$farmer->full_name.'" permanently deleted.');
    }

    /**
     * Undo the most recent farmer deletion from the confirmation toast.
     *
     * The payload is stored in the session next to the delete action and is
     * single-use: the first valid request consumes it, so replays are refused.
     * Letting the notification time out only dismisses it — it never deletes
     * data, the record simply stays in the Trash for the full 30 days.
     */
    public function undo(Request $request): RedirectResponse
    {
        $payload = $request->session()->pull('trash_undo');

        $validPayload = is_array($payload)
            && (int) ($payload['id'] ?? 0) === (int) $request->input('farmer_id')
            && ($payload['token'] ?? '') !== ''
            && hash_equals((string) $payload['token'], (string) $request->input('token'));

        if (! $validPayload) {
            return redirect()
                ->route('farmers.index')
                ->with(
                    'error',
                    'That Undo request is no longer valid. The record was not deleted — you can still restore it from the Trash.'
                );
        }

        if (now()->timestamp > (int) ($payload['created_at'] ?? 0) + self::UNDO_WINDOW_SECONDS) {
            return redirect()
                ->route('farmers.index')
                ->with(
                    'error',
                    'The undo window has expired. The record was not deleted — it is still in the Trash for up to 30 days.'
                );
        }

        $farmer = Farmer::onlyTrashed()->find((int) $payload['id']);

        if (! $farmer) {
            return redirect()
                ->route('farmers.index')
                ->with('error', 'That farmer record is no longer in the Trash.');
        }

        $farmer->restore();

        DashboardCache::invalidate();

        return redirect()
            ->route('farmers.index')
            ->with('success', 'Farmer record "'.$farmer->full_name.'" restored.');
    }

    private function logView(string $action, string $description): void
    {
        try {
            if (class_exists(SystemLog::class)) {
                SystemLog::withoutGlobalScope('active')->create([
                    'user_id' => Auth::id(),
                    'action' => $action,
                    'module' => 'Programs / Trash',
                    'description' => $description,
                    'ip_address' => request()->ip(),
                ]);
            }
        } catch (\Throwable $e) {
            // Logging must never block reads.
        }
    }
}
