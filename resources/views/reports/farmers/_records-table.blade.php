@php
    $isPaginator = $farmers instanceof \Illuminate\Contracts\Pagination\LengthAwarePaginator;
    $start = $isPaginator ? ($farmers->firstItem() ?? 1) : 1;
@endphp
<div class="max-w-full overflow-x-auto rounded-xl border border-gray-200 bg-white shadow-sm">
    <table class="w-full min-w-[1080px] text-sm">
        <thead class="bg-green-800 text-white">
            <tr>
                <th class="w-12 px-2.5 py-2 text-left align-middle text-xs font-semibold">No.</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">First Name</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Middle Name</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Last Name</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">RSBSA No.</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farmer Address</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farm Address</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Birthdate</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Farm Area</th>
                <th class="px-2.5 py-2 text-left align-middle text-xs font-semibold">Geotag</th>
            </tr>
        </thead>
        <tbody class="divide-y divide-gray-100">
            @forelse($farmers as $farmer)
            <tr class="transition hover:bg-green-50/60">
                <td class="px-2.5 py-1.5 align-middle text-xs text-gray-400 tabular-nums">
                    {{ $start + $loop->index }}
                </td>
                <td class="px-2.5 py-1.5 align-middle font-medium text-gray-800">
                    {{ $farmer->first_name }}
                </td>
                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->middle_name ?: '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle font-medium text-gray-800">
                    {{ $farmer->last_name }}
                </td>
                <td class="px-2.5 py-1.5 align-middle font-mono text-xs text-gray-600">
                    {{ $farmer->rsbsa_number ?? '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->barangay->name ?? '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->farm_location ?: '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle text-gray-600">
                    {{ $farmer->birthdate?->format('m/d/y') ?? '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle text-gray-600 tabular-nums">
                    {{ $farmer->farm_area !== null ? rtrim(rtrim(number_format((float) $farmer->farm_area, 4), '0'), '.') . ' ha' : '—' }}
                </td>
                <td class="px-2.5 py-1.5 align-middle font-mono text-xs text-gray-600">
                    {{ $farmer->geotag ?: '—' }}
                </td>
            </tr>
            @empty
            <tr>
                <td colspan="10" class="px-4 py-6 text-center text-sm text-gray-500">
                    No farmer records found.
                </td>
            </tr>
            @endforelse
        </tbody>
    </table>

    @if($isPaginator && $farmers->hasPages())
    <div class="border-t border-gray-100 px-3 py-2">
        {{ $farmers->links() }}
    </div>
    @endif
</div>

@if($isPaginator && $farmers->total() > 0)
<p class="mt-2 text-xs text-gray-500">
    Showing {{ $farmers->firstItem() }}–{{ $farmers->lastItem() }} of {{ $farmers->total() }} records
</p>
@endif
