@extends('layouts.app')

@section('title', 'Create Program')
@section('header', 'Create Program')

@section('content')

<div class="mx-auto max-w-3xl">
    <div class="mb-5 flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('programs.index') }}" class="font-medium text-green-700 hover:underline">
            Master Lists
        </a>
        <span>/</span>
        <span>Create Program</span>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-xs">
        <h2 class="text-lg font-bold text-gray-900">Program Details</h2>
        <p class="mt-1 text-sm text-gray-500">
            Programs group related worksheets. You can add worksheets and custom columns after creating the program.
        </p>

        @include('programs._form', [
            'action' => route('programs.store'),
            'method' => 'POST',
            'program' => null,
            'submitLabel' => 'Create Program',
        ])
    </div>
</div>

@endsection
