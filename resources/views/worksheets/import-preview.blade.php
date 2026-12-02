@extends('layouts.app')

@section('title', 'Import Preview')
@section('header', 'Import Preview')

@section('content')
@php
    $targetCount = $preview
        ? $preview['counts']['matched'] + $preview['counts']['new_columns']
        : 0;
@endphp

<div class="mx-auto max-w-6xl space-y-5">

    <div class="flex flex-wrap items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('programs.index') }}" class="font-medium text-green-700 hover:underline">
            Master Lists
        </a>
        <span>/</span>
        <a href="{{ route('programs.show', ['program' => $worksheet->program_id, 'worksheet' => $worksheet->id]) }}"
            class="font-medium text-green-700 hover:underline">
            {{ $worksheet->program->name }}
        </a>
        <span>/</span>
        <span class="font-medium text-gray-700">{{ $worksheet->name }}</span>
    </div>

    <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4">
        <p class="text-sm font-semibold text-amber-800">Preview only</p>
        <p class="mt-1 text-xs text-amber-700">
            Nothing has been imported yet. Review the selected sheet and column mapping,
            then confirm the import. Duplicate and empty rows are skipped.
        </p>
    </div>

    @if($error)
        <div class="rounded-2xl border border-red-200 bg-white p-6 shadow-xs">
            <p class="text-sm font-semibold text-red-700">This sheet cannot be imported.</p>
            <p class="mt-1 text-sm text-red-600">{{ $error }}</p>

            @if(count($sheets) > 1)
                <form method="GET" action="{{ route('worksheets.import.preview', $token) }}" class="mt-4">
                    <label class="block text-xs font-medium text-gray-600">
                        Try another sheet
                        <select name="sheet" onchange="this.form.submit()"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            @foreach($sheets as $sheetOption)
                                <option value="{{ $sheetOption['index'] }}" @selected($sheetOption['index'] === $sheet['index'])>
                                    {{ $sheetOption['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                </form>
            @endif

            <div class="mt-5 flex flex-wrap gap-2">
                <a href="{{ route('programs.show', ['program' => $worksheet->program_id, 'worksheet' => $worksheet->id]) }}"
                    class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200">
                    Back to worksheet
                </a>

                <form method="POST" action="{{ route('worksheets.import.destroy', $token) }}">
                    @csrf
                    @method('DELETE')
                    <button type="submit"
                        class="rounded-lg bg-red-100 px-4 py-2 text-sm font-semibold text-red-700 transition hover:bg-red-200">
                        Discard upload
                    </button>
                </form>
            </div>
        </div>
    @else
        <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-xs">
            <div class="flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h2 class="truncate text-lg font-bold text-gray-900">{{ $preview['file_name'] }}</h2>
                    <p class="mt-1 text-xs text-gray-500">
                        Sheet: {{ $preview['sheet']['name'] }}
                        · Header row {{ $preview['header_row'] }}
                        · {{ $worksheet->name }}
                    </p>
                </div>

                <span class="self-start rounded-full bg-amber-100 px-3 py-1 text-xs font-semibold text-amber-800">
                    Preview only
                </span>
            </div>

            <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                <div class="rounded-xl bg-gray-50 p-4 text-center">
                    <p class="text-2xl font-bold text-gray-800">{{ number_format($preview['counts']['total_records']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Data Rows</p>
                </div>
                <div class="rounded-xl bg-green-50 p-4 text-center">
                    <p class="text-2xl font-bold text-green-700">{{ number_format($preview['counts']['importable']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Importable</p>
                </div>
                <div class="rounded-xl bg-red-50 p-4 text-center">
                    <p class="text-2xl font-bold text-red-700">{{ number_format($preview['counts']['duplicates']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Duplicates</p>
                </div>
                <div class="rounded-xl bg-gray-50 p-4 text-center">
                    <p class="text-2xl font-bold text-gray-500">{{ number_format($preview['counts']['empty_rows']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Empty Rows</p>
                </div>
                <div class="rounded-xl bg-blue-50 p-4 text-center">
                    <p class="text-2xl font-bold text-blue-700">{{ number_format($preview['counts']['matched']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">Matched Columns</p>
                </div>
                <div class="rounded-xl bg-emerald-50 p-4 text-center">
                    <p class="text-2xl font-bold text-emerald-700">{{ number_format($preview['counts']['new_columns']) }}</p>
                    <p class="mt-1 text-xs text-gray-500">New Columns</p>
                </div>
            </div>

            @if($preview['worksheet_has_columns'])
                <div class="mt-4 rounded-xl bg-blue-50 p-3 text-xs text-blue-800">
                    Headers are matched to existing columns automatically. You can map a header to another
                    existing column, create a new column, or ignore it before importing.
                </div>
            @else
                <div class="mt-4 rounded-xl bg-emerald-50 p-3 text-xs text-emerald-800">
                    This worksheet has no columns yet. Importing will create columns from the selected headers
                    and preserve all imported rows.
                </div>
            @endif
        </div>

        @if(count($preview['sheets']) > 1)
            <div class="rounded-2xl border border-gray-100 bg-white p-5 shadow-xs">
                <form method="GET" action="{{ route('worksheets.import.preview', $token) }}"
                    class="flex flex-col gap-3 sm:flex-row sm:items-end">
                    <label class="block flex-1 text-sm font-medium text-gray-700">
                        Choose worksheet sheet
                        <select name="sheet"
                            class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                            @foreach($preview['sheets'] as $sheetOption)
                                <option value="{{ $sheetOption['index'] }}" @selected($sheetOption['index'] === $preview['sheet']['index'])>
                                    {{ $sheetOption['name'] }}
                                </option>
                            @endforeach
                        </select>
                    </label>
                    <button type="submit"
                        class="rounded-lg bg-gray-100 px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-200">
                        Load sheet
                    </button>
                </form>
            </div>
        @endif

        <form method="POST" action="{{ route('worksheets.import.commit', $token) }}"
            class="space-y-5">
            @csrf
            <input type="hidden" name="sheet" value="{{ $preview['sheet']['index'] }}">

            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-xs">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-gray-800">Column Mapping</h3>
                    <p class="mt-0.5 text-xs text-gray-500">
                        Choose where each file header is stored. Change a mapping and refresh the preview
                        to recalculate duplicate counts before importing.
                    </p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full min-w-[820px] text-sm">
                        <thead class="bg-gray-50 text-xs uppercase tracking-wide text-gray-500">
                            <tr>
                                <th class="px-5 py-3 text-left">File Header</th>
                                <th class="px-5 py-3 text-left">Sample Values</th>
                                <th class="px-5 py-3 text-left">Import As</th>
                                <th class="px-5 py-3 text-left">Type</th>
                                <th class="px-5 py-3 text-left">Status</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @foreach($preview['headers'] as $header)
                                @php
                                    $map = $header['mapping'];
                                    $selectedValue = $map['action'] === 'existing'
                                        ? 'existing:'.$map['column_id']
                                        : $map['action'];
                                @endphp
                                <tr class="align-top hover:bg-gray-50">
                                    <td class="px-5 py-4">
                                        <p class="font-semibold text-gray-800">{{ $header['label'] }}</p>
                                        <p class="mt-0.5 text-2xs text-gray-400">Column {{ $header['index'] + 1 }}</p>
                                    </td>
                                    <td class="px-5 py-4 text-xs text-gray-600">
                                        {{ $header['samples'] ? implode(' · ', array_slice($header['samples'], 0, 3)) : 'No sample values' }}
                                    </td>
                                    <td class="px-5 py-4">
                                        <select name="mapping[{{ $header['index'] }}]"
                                            class="w-full min-w-[190px] rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                                            <option value="ignore" @selected($selectedValue === 'ignore')>Ignore this header</option>
                                            <option value="new" @selected($selectedValue === 'new')>Create a new column</option>
                                            @foreach($preview['existing_columns'] as $column)
                                                <option value="existing:{{ $column['id'] }}" @selected($selectedValue === 'existing:'.$column['id'])>
                                                    {{ $column['name'] }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-5 py-4">
                                        <select name="type[{{ $header['index'] }}]"
                                            class="w-full min-w-[110px] rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">
                                            @foreach(['text' => 'Text', 'number' => 'Number', 'date' => 'Date'] as $typeValue => $typeLabel)
                                                <option value="{{ $typeValue }}" @selected($map['type'] === $typeValue)>
                                                    {{ $typeLabel }}
                                                </option>
                                            @endforeach
                                        </select>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if($map['action'] === 'existing')
                                            <span class="rounded-full bg-green-100 px-2.5 py-1 text-2xs font-semibold text-green-700">
                                                {{ $map['auto_matched'] ? 'Matched' : 'Mapped' }}
                                            </span>
                                        @elseif($map['action'] === 'new')
                                            <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-2xs font-semibold text-emerald-700">
                                                New column
                                            </span>
                                        @else
                                            <span class="rounded-full bg-gray-100 px-2.5 py-1 text-2xs font-semibold text-gray-500">
                                                Ignored
                                            </span>
                                        @endif
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="overflow-hidden rounded-2xl border border-gray-100 bg-white shadow-xs">
                <div class="border-b border-gray-100 px-5 py-4">
                    <h3 class="text-sm font-semibold text-gray-800">Sample Rows</h3>
                    <p class="mt-0.5 text-xs text-gray-500">First {{ count($preview['sample_records']) }} row(s) from the selected sheet.</p>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead class="bg-gray-50 text-xs text-gray-600">
                            <tr>
                                @foreach($preview['headers'] as $header)
                                    <th class="whitespace-nowrap px-4 py-3 text-left">{{ $header['label'] }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100">
                            @forelse($preview['sample_records'] as $sample)
                                <tr class="hover:bg-gray-50">
                                    @foreach($sample as $value)
                                        <td class="max-w-[240px] truncate px-4 py-3 text-xs text-gray-600" title="{{ $value }}">
                                            {{ $value !== '' ? $value : '—' }}
                                        </td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($preview['headers']) }}" class="px-4 py-8 text-center text-sm text-gray-400">
                                        No sample rows.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            @if($errors->any())
                <div class="rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700">
                    <ul class="list-inside list-disc space-y-0.5">
                        @foreach($errors->all() as $error)
                            <li>{{ $error }}</li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:items-center sm:justify-between">
                <a href="{{ route('programs.show', ['program' => $worksheet->program_id, 'worksheet' => $worksheet->id]) }}"
                    class="rounded-lg bg-gray-100 px-4 py-2 text-center text-sm font-semibold text-gray-700 transition hover:bg-gray-200">
                    Cancel
                </a>

                <div class="flex flex-col gap-2 sm:flex-row">
                    <button type="submit" formmethod="GET"
                        formaction="{{ route('worksheets.import.preview', $token) }}"
                        class="rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 transition hover:bg-gray-100">
                        Refresh preview
                    </button>

                    <button type="submit"
                        @disabled($targetCount === 0)
                        class="rounded-lg bg-green-700 px-5 py-2 text-sm font-semibold text-white transition hover:bg-green-800 disabled:cursor-not-allowed disabled:opacity-50">
                        Import {{ number_format($preview['counts']['importable']) }} record(s)
                    </button>
                </div>
            </div>
        </form>

        <form method="POST" action="{{ route('worksheets.import.destroy', $token) }}">
            @csrf
            @method('DELETE')
            <button type="submit"
                class="text-xs font-semibold text-red-600 hover:underline">
                Discard this upload
            </button>
        </form>
    @endif

</div>
@endsection
