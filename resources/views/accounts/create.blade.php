@extends('layouts.app')

@section('title', 'Add Account')
@section('header', 'Add New Account')

@section('content')

<div class="max-w-xl mx-auto bg-white rounded-2xl shadow p-8">

    <form method="POST" action="{{ route('accounts.store') }}">
        @csrf

        {{-- Name --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Full Name <span class="text-red-500">*</span>
            </label>
            <input type="text" name="name" value="{{ old('name') }}"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="Juan Dela Cruz" />
            @error('name')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Email --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Email Address <span class="text-red-500">*</span>
            </label>
            <input type="email" name="email" value="{{ old('email') }}"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="juan@da.gov.ph" />
            @error('email')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Role --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Role <span class="text-red-500">*</span>
            </label>
            <select name="role"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500">
                <option value="">-- Select Role --</option>
                <option value="admin"
                    {{ old('role') === 'admin' ? 'selected' : '' }}>
                    Admin
                </option>
                <option value="staff"
                    {{ old('role') === 'staff' ? 'selected' : '' }}>
                    Staff
                </option>
            </select>
            @error('role')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Agency --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Agency
            </label>
            <select name="agency_id"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500">
                <option value="">-- No Agency --</option>
                @foreach($agencies as $agency)
                <option value="{{ $agency->id }}"
                    {{ old('agency_id') == $agency->id ? 'selected' : '' }}>
                    {{ $agency->abbreviation }} — {{ $agency->name }}
                </option>
                @endforeach
            </select>
            @error('agency_id')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Password --}}
        <div class="mb-5">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Password <span class="text-red-500">*</span>
            </label>
            <input type="password" name="password"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="Min. 8 characters" />
            @error('password')
                <p class="text-red-500 text-xs mt-1">{{ $message }}</p>
            @enderror
        </div>

        {{-- Confirm Password --}}
        <div class="mb-8">
            <label class="block text-sm font-medium text-gray-700 mb-1">
                Confirm Password <span class="text-red-500">*</span>
            </label>
            <input type="password" name="password_confirmation"
                class="w-full border border-gray-300 rounded-lg px-4 py-2 text-sm
                       focus:outline-none focus:ring-2 focus:ring-green-500"
                placeholder="Repeat password" />
        </div>

        {{-- Buttons --}}
        <div class="flex gap-3">
            <button type="submit"
                class="bg-green-700 hover:bg-green-800 text-white text-sm
                       font-medium px-6 py-2 rounded-lg transition">
                Create Account
            </button>
            <a href="{{ route('accounts.index') }}"
                class="bg-gray-100 hover:bg-gray-200 text-gray-700 text-sm
                       font-medium px-6 py-2 rounded-lg transition">
                Cancel
            </a>
        </div>

    </form>
</div>

@endsection