@extends('layouts.app')

@section('title', 'Send Notification')
@section('header', 'Send Notification')

@section('content')
<div class="max-w-xl mx-auto bg-white rounded-2xl shadow p-8">

    <form method="POST" action="{{ route('notifications.store') }}">
        @csrf

        {{-- Title --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Title <span class="text-red-500">*</span>
            </label>
            <input type="text" name="title"
                value="{{ old('title') }}"
                class="w-full border border-gray-300 rounded-lg px-4
                       py-2 text-sm focus:outline-none
                       focus:ring-2 focus:ring-green-500"
                placeholder="e.g. System Maintenance Tonight" />
            @error('title')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Message --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Message <span class="text-red-500">*</span>
            </label>
            <textarea name="message" rows="4"
                class="w-full border border-gray-300 rounded-lg px-4
                       py-2 text-sm focus:outline-none
                       focus:ring-2 focus:ring-green-500"
                placeholder="Write your notification message...">{{ old('message') }}</textarea>
            @error('message')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Send To --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Send To <span class="text-red-500">*</span>
            </label>
            <select name="send_to" id="send_to"
                onchange="toggleUserSelect(this.value)"
                class="w-full border border-gray-300 rounded-lg px-4
                       py-2 text-sm focus:outline-none
                       focus:ring-2 focus:ring-green-500">
                <option value="">-- Select Recipients --</option>
                <option value="all"
                    {{ old('send_to') === 'all' ? 'selected' : '' }}>
                    All Users
                </option>
                <option value="admins"
                    {{ old('send_to') === 'admins' ? 'selected' : '' }}>
                    Admins Only
                </option>
                <option value="specific"
                    {{ old('send_to') === 'specific' ? 'selected' : '' }}>
                    Specific User
                </option>
            </select>
            @error('send_to')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Specific User (shown conditionally) --}}
        <div id="user-select-wrapper"
             class="{{ old('send_to') === 'specific'
                        ? '' : 'hidden' }} mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Select User
            </label>
            <select name="user_id"
                class="w-full border border-gray-300 rounded-lg px-4
                       py-2 text-sm focus:outline-none
                       focus:ring-2 focus:ring-green-500">
                <option value="">-- Select User --</option>
                @foreach($users as $user)
                <option value="{{ $user->id }}"
                    {{ old('user_id') == $user->id ? 'selected' : '' }}>
                    {{ $user->name }} ({{ $user->role }})
                </option>
                @endforeach
            </select>
            @error('user_id')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Buttons --}}
        <div class="flex gap-3 mt-6">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white
                       text-sm font-medium px-6 py-2 rounded-lg
                       transition">
                Send Notification
            </button>
            <a href="{{ route('notifications.index') }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700
                       text-sm font-medium px-6 py-2 rounded-lg
                       transition">
                Cancel
            </a>
        </div>

    </form>
</div>
@endsection

@push('scripts')
<script>
function toggleUserSelect(value) {
    const wrapper = document.getElementById('user-select-wrapper');
    wrapper.classList.toggle('hidden', value !== 'specific');
}
</script>
@endpush