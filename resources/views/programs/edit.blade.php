@extends('layouts.app')

@section('title', 'Edit Program')
@section('header', 'Edit Program')

@section('content')

<div class="mx-auto max-w-3xl">
    <div class="mb-5 flex items-center gap-2 text-sm text-gray-500">
        <a href="{{ route('programs.index') }}" class="font-medium text-green-700 hover:underline">
            Master Lists
        </a>
        <span>/</span>
        <a href="{{ route('programs.show', $program) }}" class="font-medium text-green-700 hover:underline">
            {{ $program->name }}
        </a>
        <span>/</span>
        <span>Edit</span>
    </div>

    <div class="rounded-2xl border border-gray-100 bg-white p-6 shadow-xs">
        <h2 class="text-lg font-bold text-gray-900">Program Details</h2>

        @include('programs._form', [
            'action' => route('programs.update', $program),
            'method' => 'PATCH',
            'program' => $program,
            'submitLabel' => 'Save Changes',
        ])
    </div>
</div>

@endsection
