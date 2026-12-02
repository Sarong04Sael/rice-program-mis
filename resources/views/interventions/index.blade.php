@extends('layouts.app')

@section('title', 'Interventions')
@section('header', 'Interventions')

@section('content')

{{-- ── FILTERS (auto-filter, responsive wrap) ───────────── --}}
<form id="intervention-filters" method="GET" action="{{ route('interventions.index') }}"
      x-data="{
          t: null,
          submitDebounced() {
              clearTimeout(this.t);
              this.t = setTimeout(() => this.$el.requestSubmit(), 350);
          },
          submitNow() {
              clearTimeout(this.t);
              this.$el.requestSubmit();
          }
      }"
      @submit="clearTimeout(t)"
      class="mb-2 rounded-xl border border-gray-200 bg-white px-3 py-2 shadow-sm">
    <div class="flex flex-col gap-2 lg:flex-row lg:flex-wrap lg:items-center lg:gap-2">
        {{-- Search Farmer --}}
        <div class="relative min-w-0 flex-1 lg:min-w-[220px]">
            <label for="intervention-search" class="sr-only">Search farmer</label>
            <svg class="pointer-events-none absolute left-2.5 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" d="m21 21-4.35-4.35m0 0A7.5 7.5 0 1 0 5.65 5.65a7.5 7.5 0 0 0 10.6 10.6Z"/>
            </svg>
            <input id="intervention-search" type="search" name="search" value="{{ $search }}"
                placeholder="Search farmer name or RSBSA..."
                autocomplete="off"
                @input="submitDebounced()"
                @search="submitNow()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white py-2 pl-8 pr-8 text-sm text-gray-800 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20" />
            @if(filled($search))
            <a href="{{ route('interventions.index', array_filter(['type' => $type, 'agency_id' => $agency, 'funding_source' => $funding, 'cropping_season' => $croppingSeason ?? null, 'cropping_year' => $croppingYear ?? null], fn ($v) => $v !== null && $v !== '')) }}"
                class="absolute right-2 top-1/2 grid h-6 w-6 -translate-y-1/2 place-items-center rounded text-gray-400 hover:bg-gray-100 hover:text-gray-600"
                title="Clear search" aria-label="Clear search">
                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M6 18 18 6M6 6l12 12"/></svg>
            </a>
            @endif
        </div>

        <div class="lg:w-[150px] lg:shrink-0">
            <label for="intervention-type" class="sr-only">Intervention type</label>
            <select id="intervention-type" name="type" @change="submitNow()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2.5 pr-8 text-sm text-gray-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20">
                <option value="">All Types</option>
                @foreach(['Seeds','Fertilizer','Machinery','Training'] as $t)
                <option value="{{ $t }}" {{ $type === $t ? 'selected' : '' }}>{{ $t }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:w-[150px] lg:shrink-0">
            <label for="intervention-agency" class="sr-only">Agency</label>
            <select id="intervention-agency" name="agency_id" @change="submitNow()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2.5 pr-8 text-sm text-gray-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20">
                <option value="">All Agencies</option>
                @foreach($agencies as $a)
                <option value="{{ $a->id }}" {{ (string) $agency === (string) $a->id ? 'selected' : '' }}>{{ $a->abbreviation ?? $a->name }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:w-[140px] lg:shrink-0">
            <label for="intervention-funding" class="sr-only">Funding source</label>
            <select id="intervention-funding" name="funding_source" @change="submitNow()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2.5 pr-8 text-sm text-gray-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20">
                <option value="">All Funding</option>
                <option value="National" {{ $funding === 'National' ? 'selected' : '' }}>National</option>
                <option value="Provincial" {{ $funding === 'Provincial' ? 'selected' : '' }}>Provincial</option>
                <option value="Local" {{ $funding === 'Local' ? 'selected' : '' }}>Local</option>
            </select>
        </div>

        <div class="lg:w-[150px] lg:shrink-0">
            <label for="intervention-cropping-season" class="sr-only">Cropping season</label>
            <select id="intervention-cropping-season" name="cropping_season" @change="submitNow()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2.5 pr-8 text-sm text-gray-800 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20">
                <option value="">All Seasons</option>
                @foreach(['Dry Season','Wet Season','All Seasons'] as $cs)
                <option value="{{ $cs }}" {{ ($croppingSeason ?? '') === $cs ? 'selected' : '' }}>{{ $cs }}</option>
                @endforeach
            </select>
        </div>

        <div class="lg:w-[120px] lg:shrink-0">
            <label for="intervention-cropping-year" class="sr-only">Cropping year</label>
            <input id="intervention-cropping-year" type="number" name="cropping_year" min="1900" max="2100" step="1"
                value="{{ $croppingYear ?? '' }}" placeholder="Year"
                @change="submitNow()" @input="submitDebounced()"
                class="h-11 w-full rounded-lg border border-gray-300 bg-white px-2.5 text-sm text-gray-800 placeholder:text-gray-400 focus:border-green-600 focus:outline-none focus:ring-2 focus:ring-green-600/20" />
        </div>

        <a href="{{ route('interventions.create') }}"
            class="inline-flex h-11 shrink-0 items-center justify-center gap-1.5 whitespace-nowrap rounded-lg bg-green-700 px-4 text-sm font-semibold text-white transition hover:bg-green-800 focus:outline-none focus:ring-2 focus:ring-green-600/30 lg:ml-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M12 4.5v15m7.5-7.5h-15"/></svg>
            Add Intervention
        </a>
    </div>
</form>

{{-- ── TABLE (immediately below filters) ───────────────────────── --}}
<div class="max-w-full overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
    <table class="w-full min-w-[900px] text-sm">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="w-12 px-2.5 py-2 text-left align-middle text-xs font-semibold">#</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farmer</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Type</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Agency</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Funding</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Cropping Season</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Cropping Year</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Date</th>
                <th class="w-44 px-2.5 py-2 text-center align-middle text-xs font-semibold">Actions</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($interventions as $intervention)
            <tr class="transition hover:bg-green-50/60">
                <td class="px-2.5 py-1.5 align-middle text-xs text-gray-400 tabular-nums">
                    {{ $interventions->firstItem() + $loop->index }}
                </td>

                <td class="px-2.5 py-1.5 align-middle">
                    @if($intervention->farmer)
                        <a href="{{ route('farmers.show', $intervention->farmer) }}"
                           class="font-medium text-green-700 hover:underline">
                            {{ $intervention->farmer->full_name }}
                        </a>
                        <p class="font-mono text-xs text-gray-500">{{ $intervention->farmer->rsbsa_number ?? '—' }}</p>
                    @else
                        <span class="text-gray-400 italic">No linked farmer</span>
                    @endif
                </td>

                <td class="px-2.5 py-1.5 align-middle">
                    <span class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium
                        @switch($intervention->type)
                            @case('Seeds') bg-green-100 text-green-700 @break
                            @case('Fertilizer') bg-blue-100 text-blue-700 @break
                            @case('Machinery') bg-amber-100 text-amber-700 @break
                            @case('Training') bg-purple-100 text-purple-700 @break
                            @default bg-gray-100 text-gray-700
                        @endswitch">{{ $intervention->type }}</span>
                </td>

                <td class="px-2.5 py-1.5 align-middle text-gray-700">
                    {{ $intervention->agency->abbreviation ?? '—' }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-gray-700">
                    {{ $intervention->funding_source }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $intervention->cropping_season ?? '—' }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $intervention->cropping_year ?? '—' }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $intervention->distribution_date?->format('M d, Y') ?? '—' }}
                </td>

                <td class="px-2.5 py-1.5 align-middle text-center">
                    <div class="flex items-center justify-center gap-1">
                        <a href="{{ route('interventions.show', $intervention) }}"
                            class="inline-flex h-7 items-center rounded-md border border-gray-300 bg-white px-2 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                            View
                        </a>
                        <a href="{{ route('interventions.edit', $intervention) }}"
                            class="inline-flex h-7 items-center rounded-md border border-gray-300 bg-white px-2 text-xs font-medium text-gray-700 transition hover:bg-gray-50">
                            Edit
                        </a>
                        @if(auth()->user()?->isAdmin())
                        <form method="POST" action="{{ route('interventions.destroy', $intervention) }}">
                            @csrf
                            @method('DELETE')
                            <button type="button" x-data
                                @click="$dispatch('open-delete-modal', {
                                    form: $el.closest('form'),
                                    title: 'Delete Intervention Record?',
                                    message: 'This action cannot be undone. Are you sure you want to permanently delete this intervention record?'
                                })"
                                class="inline-flex h-7 items-center rounded-md border border-red-200 bg-white px-2 text-xs font-medium text-red-700 transition hover:bg-red-50">
                                Delete
                            </button>
                        </form>
                        @endif
                    </div>
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="9" class="px-4 py-6 text-center text-sm text-gray-500">
                    No intervention records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($interventions->hasPages())
    <div class="border-t border-gray-100 px-3 py-2">
        {{ $interventions->links() }}
    </div>
    @endif
</div>

@if($interventions->total() > 0)
<p class="mt-2 text-xs text-gray-500">
    Showing {{ $interventions->firstItem() }}–{{ $interventions->lastItem() }} of {{ $interventions->total() }} records
</p>
@endif

@endsection
