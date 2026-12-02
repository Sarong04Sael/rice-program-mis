@php
    $editing = $program !== null;
@endphp

<form method="POST" action="{{ $action }}" class="mt-6 space-y-5">
    @csrf
    @if($method !== 'POST')
        @method($method)
    @endif

    <div>
        <label for="name" class="block text-sm font-semibold text-gray-700">
            Program Name <span class="text-red-600">*</span>
        </label>
        <input id="name" name="name" type="text" required maxlength="150"
            value="{{ old('name', $program->name ?? '') }}"
            placeholder="e.g. Hybrid Rice Seeds"
            class="mt-1.5 w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 @error('name') border-red-400 @enderror" />
        @error('name')
            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
        <p class="mt-1 text-xs text-gray-500">
            Program names must be unique.
        </p>
    </div>

    <div>
        <label for="description" class="block text-sm font-semibold text-gray-700">
            Description <span class="font-normal text-gray-400">(optional)</span>
        </label>
        <textarea id="description" name="description" rows="4" maxlength="2000"
            placeholder="Brief description of this program..."
            class="mt-1.5 w-full resize-y rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:outline-none focus:ring-2 focus:ring-green-500 @error('description') border-red-400 @enderror">{{ old('description', $program->description ?? '') }}</textarea>
        @error('description')
            <p class="mt-1 text-xs font-medium text-red-600">{{ $message }}</p>
        @enderror
    </div>

    <div class="flex flex-col-reverse gap-2 border-t border-gray-100 pt-5 sm:flex-row sm:justify-end">
        <a href="{{ $editing ? route('programs.show', $program) : route('programs.index') }}"
            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-gray-100 px-5 py-2.5 text-sm font-semibold text-gray-700 transition hover:bg-gray-200">
            Cancel
        </a>

        <button type="submit"
            class="inline-flex min-h-[44px] items-center justify-center rounded-lg bg-green-700 px-5 py-2.5 text-sm font-semibold text-white transition hover:bg-green-800">
            {{ $submitLabel }}
        </button>
    </div>
</form>
