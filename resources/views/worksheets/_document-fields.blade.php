@php
    $documentWorksheet = $documentWorksheet ?? null;
@endphp

<div class="mt-5 border-t border-gray-100 pt-4">
    <h4 class="text-xs font-bold uppercase tracking-wide text-gray-500">DOCUMENT DETAILS</h4>
    <p class="mt-0.5 text-xs text-gray-400">Optional details shown above this worksheet's records.</p>

    <div class="mt-3 grid grid-cols-1 gap-3 sm:grid-cols-2">
        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
            Document Title
            <input type="text" name="document_title" maxlength="255"
                value="{{ old('document_title', $documentWorksheet?->document_title) }}"
                placeholder="e.g. Masterlist of Beneficiaries"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Province
            <input type="text" name="province" maxlength="150"
                value="{{ old('province', $documentWorksheet?->province) }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Municipality
            <input type="text" name="municipality" maxlength="150"
                value="{{ old('municipality', $documentWorksheet?->municipality) }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Document Date
            <input type="date" name="document_date"
                value="{{ old('document_date', $documentWorksheet?->document_date?->format('Y-m-d')) }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700">
            Revision Number
            <input type="text" name="revision_number" maxlength="100"
                value="{{ old('revision_number', $documentWorksheet?->revision_number) }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
            Prepared By
            <input type="text" name="prepared_by" maxlength="150"
                value="{{ old('prepared_by', $documentWorksheet?->prepared_by) }}"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500" />
        </label>

        <label class="block text-sm font-medium text-gray-700 sm:col-span-2">
            Remarks
            <textarea name="remarks" rows="3" maxlength="2000"
                class="mt-1 w-full rounded-lg border border-gray-300 px-3 py-2 text-sm focus:outline-none focus:ring-2 focus:ring-green-500">{{ old('remarks', $documentWorksheet?->remarks) }}</textarea>
        </label>
    </div>
</div>
