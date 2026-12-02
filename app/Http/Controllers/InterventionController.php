<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreInterventionRequest;
use App\Http\Requests\UpdateInterventionRequest;
use App\Models\Agency;
use App\Models\Barangay;
use App\Models\Farmer;
use App\Models\Intervention;
use App\Models\InterventionItem;
use App\Services\FarmerNotificationService;
use App\Support\DashboardCache;
use App\Support\FarmerSearch;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class InterventionController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $type = $request->input('type');
        $agency = $request->input('agency_id');
        $funding = $request->input('funding_source');
        $season = $request->input('season');
        $croppingSeason = $request->input('cropping_season');
        $croppingYear = $request->input('cropping_year');

        $search = trim((string) $request->input('search', ''));

        $interventions = Intervention::with([
            'farmer' => fn ($q) => $q->withTrashed(),
            'agency',
        ])
            ->when($search !== '', function ($q) use ($search) {
                $q->whereHas('farmer', fn ($farmer) => $farmer->where(FarmerSearch::match($search)));
            })
            ->when($type, fn ($q) => $q->where('type', $type))
            ->when($agency, fn ($q) => $q->where('agency_id', $agency))
            ->when($funding, fn ($q) => $q->where('funding_source', $funding))
            ->when($season, fn ($q) => $q->where('season', 'like', "%{$season}%"))
            ->when($croppingSeason, fn ($q) => $q->where('cropping_season', $croppingSeason))
            ->when($croppingYear, fn ($q) => $q->where('cropping_year', $croppingYear))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        $agencies = Agency::orderBy('name')->get();

        return view('interventions.index', compact(
            'interventions',
            'agencies',
            'search',
            'type',
            'agency',
            'funding',
            'season',
            'croppingSeason',
            'croppingYear'
        ));
    }

    // JSON autocomplete for the shared farmerSearch() Alpine component
    // (intervention create/edit + complaint forms). Returns only the fields
    // the dropdown renders — id, name, RSBSA, barangay — never contact or
    // other sensitive attributes.
    public function searchFarmers(Request $request)
    {
        $q = $request->string('q', '')->toString();

        if (mb_strlen($q) < 2) {
            return response()->json(['results' => []]);
        }

        $farmers = Farmer::with('barangay:id,name')
            ->where(FarmerSearch::match($q))
            ->orderBy('last_name')
            ->orderBy('first_name')
            ->limit(15)
            ->get(['id', 'first_name', 'middle_name', 'last_name', 'suffix', 'rsbsa_number', 'barangay_id']);

        return response()->json([
            'results' => $farmers->map(fn (Farmer $farmer) => [
                'id' => $farmer->id,
                'name' => $farmer->full_name,
                'rsbsa_number' => $farmer->rsbsa_number,
                'barangay' => $farmer->barangay->name ?? null,
            ])->values(),
        ]);
    }

    public function create(Request $request)
    {
        $interventionItems = InterventionItem::where('is_active', true)->get()->groupBy('category');
        $selectedFarmer = $request->input('farmer_id')
            ? Farmer::with('barangay')->find($request->input('farmer_id'))
            : null;
        $agencies = Agency::selectable()->orderBy('name')->get();
        $farmers = Farmer::with('barangay')->orderBy('first_name')->get();
        $interventionTypes = ['Seeds', 'Fertilizer', 'Machinery', 'Training'];

        return view('interventions.create', compact(
            'agencies',
            'farmers',
            'interventionTypes',
            'interventionItems',
            'selectedFarmer'
        ));
    }

    public function store(StoreInterventionRequest $request, FarmerNotificationService $notifier)
    {
        $data = $request->validated();
        $intervention = Intervention::create($data);

        // Notification is a side effect: if it fails, the intervention is
        // already saved, so log it and continue rather than returning a 500.
        try {
            $notifier->notifyInterventionAdded($intervention);
        } catch (\Throwable $e) {
            Log::error('Failed to send intervention notification.', [
                'intervention_id' => $intervention->id,
                'exception' => $e->getMessage(),
            ]);
        }

        DashboardCache::invalidate();

        return redirect()->route('interventions.index')->with('success', 'Intervention created successfully.');
    }

    public function show(Intervention $intervention)
    {
        $intervention->load(['farmer.barangay', 'agency']);

        return view('interventions.show', compact('intervention'));
    }

    public function edit(Intervention $intervention)
    {
        $interventionItems = InterventionItem::where('is_active', true)->get()->groupBy('category');
        $intervention->load(['farmer.barangay', 'agency']);
        $agencies = Agency::selectable()->orderBy('name')->get();

        // Historical interventions may reference an agency that is no longer
        // selectable (BSWM / PHILMECH). Keep that agency in the options so the
        // record stays editable without silently losing its agency on save.
        if ($intervention->agency
            && ! $agencies->contains('id', $intervention->agency_id)) {
            $agencies->push($intervention->agency);
        }

        $farmers = Farmer::with('barangay')->orderBy('first_name')->get();
        $interventionTypes = ['Seeds', 'Fertilizer', 'Machinery', 'Training'];
        $barangays = Barangay::orderBy('name')->get();

        return view('interventions.edit', compact(
            'intervention',
            'agencies',
            'farmers',
            'interventionTypes',
            'interventionItems',
            'barangays'
        ));
    }

    public function update(UpdateInterventionRequest $request, Intervention $intervention)
    {
        $intervention->update($request->validated());
        DashboardCache::invalidate();

        return redirect()->route('interventions.index')->with('success', 'Intervention updated successfully.');
    }

    public function destroy(Intervention $intervention)
    {
        $intervention->delete();
        DashboardCache::invalidate();

        return redirect()->route('interventions.index')->with('success', 'Intervention deleted successfully.');
    }
}
