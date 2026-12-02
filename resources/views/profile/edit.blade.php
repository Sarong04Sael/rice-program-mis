@extends('layouts.app')

@section('title', 'My Profile')

@section('header', 'My Profile')

@section('content')

<div class="max-w-3xl mx-auto space-y-4">

    <!-- Top Navigation Bar (Back Button) -->
    <div class="flex items-center justify-between">
        <a href="{{ route('dashboard') }}" 
           class="inline-flex items-center gap-2 text-sm font-medium text-gray-600 hover:text-green-700 transition">
            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
            </svg>
            Back to Dashboard
        </a>
    </div>

    <!-- Main Profile Card Form -->
    <form method="POST" 
          action="{{ route('profile.update') }}" 
          class="bg-white rounded-2xl shadow-sm border border-gray-200 overflow-hidden">
        
        @csrf
        @method('patch')

        <!-- Header Avatar Banner -->
        <div class="bg-green-700 px-6 py-8 text-white">
            <div class="flex items-center gap-5">
                <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-full bg-white shadow-inner">
                    <svg xmlns="http://www.w3.org/2000/svg"
                        fill="none"
                        viewBox="0 0 24 24"
                        stroke-width="1.8"
                        stroke="currentColor"
                        class="h-10 w-10 text-green-700">
                        <path stroke-linecap="round"
                            stroke-linejoin="round"
                            d="M15.75 6.75a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0ZM4.5 20.25a8.25 8.25 0 0115 0"/>
                    </svg>
                </div>

                <div class="min-w-0">
                    <h2 class="text-2xl font-bold truncate">
                        {{ auth()->user()->name }}
                    </h2>
                    <p class="text-green-100 truncate">
                        {{ auth()->user()->email }}
                    </p>
                </div>
            </div>
        </div>

        <!-- Editable Form Fields -->
        <div class="p-6 space-y-5">

            <!-- Flash Success Message (Optional) -->
            @if (session('status') === 'profile-updated')
                <div class="p-4 rounded-xl bg-green-50 border border-green-200 text-green-800 text-sm font-medium">
                    Profile successfully updated!
                </div>
            @endif

            <!-- Input: Name -->
            <div>
                <label for="name" class="block text-sm font-medium text-gray-700 mb-1">
                    Full Name
                </label>
                <input type="text" 
                       name="name" 
                       id="name" 
                       value="{{ old('name', auth()->user()->name) }}" 
                       required
                       class="w-full rounded-xl border border-gray-300 bg-white py-2.5 px-3 text-gray-800 focus:border-green-600 focus:ring-green-600 transition shadow-sm">
                @error('name')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Input: Email -->
            <div>
                <label for="email" class="block text-sm font-medium text-gray-700 mb-1">
                    Email Address
                </label>
                <input type="email" 
                       name="email" 
                       id="email" 
                       value="{{ old('email', auth()->user()->email) }}" 
                       required
                       class="w-full rounded-xl border border-gray-300 bg-white py-2.5 px-3 text-gray-800 focus:border-green-600 focus:ring-green-600 transition shadow-sm">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <!-- Read-only: Role -->
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">
                    Account Role (System Maintained)
                </label>
                <input type="text" 
                       disabled 
                       value="{{ auth()->user()->isAdmin() ? 'System Administrator' : 'Staff' }}"
                       class="w-full rounded-xl border border-gray-200 bg-gray-100 py-2.5 px-3 text-gray-500 cursor-not-allowed">
            </div>

            <!-- Read-only: Date Created -->
            <div>
                <label class="block text-xs font-semibold text-gray-400 uppercase tracking-wider mb-1">
                    Account Created
                </label>
                <input type="text" 
                       disabled 
                       value="{{ auth()->user()->created_at->format('F d, Y') }}"
                       class="w-full rounded-xl border border-gray-200 bg-gray-100 py-2.5 px-3 text-gray-500 cursor-not-allowed">
            </div>

            <!-- Action Buttons -->
            <div class="pt-4 border-t border-gray-100 flex items-center justify-end gap-3">
                <a href="{{ route('dashboard') }}" 
                   class="px-4 py-2.5 text-sm font-medium text-gray-700 bg-gray-100 rounded-xl hover:bg-gray-200 transition">
                    Cancel
                </a>
                
                <button type="submit" 
                        class="px-5 py-2.5 text-sm font-medium text-white bg-green-700 rounded-xl hover:bg-green-800 transition shadow-sm">
                    Save Changes
                </button>
            </div>

        </div>

    </form>

</div>

@endsection
