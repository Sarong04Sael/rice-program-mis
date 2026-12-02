@extends('emails.layout')

@section('content')

<span class="badge badge-info">New Intervention</span>

<h2>Intervention Record Added</h2>

<p>
    A new intervention has been recorded in the
    Rice Program MIS system.
</p>

<div class="info-box">
    <table>
        <tr>
            <td>Farmer</td>
            <td>
                <strong>
                    {{ $intervention->farmer?->full_name ?? 'No linked farmer' }}
                </strong>
            </td>
        </tr>
        <tr>
            <td>RSBSA Number</td>
            <td>
                {{ $intervention->farmer?->rsbsa_number
                    ?? 'Not provided' }}
            </td>
        </tr>
        <tr>
            <td>Barangay</td>
            <td>
                {{ $intervention->farmer?->barangay?->name ?? '—' }}
            </td>
        </tr>
        <tr>
            <td>Type</td>
            <td>
                <strong>{{ $intervention->type }}</strong>
            </td>
        </tr>
        <tr>
            <td>Agency</td>
            <td>
                {{ $intervention->agency->abbreviation ?? '—' }}
            </td>
        </tr>
        <tr>
            <td>Funding Source</td>
            <td>{{ $intervention->funding_source }}</td>
        </tr>
        <tr>
            <td>Season</td>
            <td>{{ $intervention->season ?? '—' }}</td>
        </tr>
        <tr>
            <td>Date Distributed</td>
            <td>
                {{ $intervention->distribution_date
                    ->format('M d, Y') }}
            </td>
        </tr>
        @if($intervention->description)
        <tr>
            <td>Description</td>
            <td>{{ $intervention->description }}</td>
        </tr>
        @endif
    </table>
</div>

<a href="{{ $intervention->farmer ? route('farmers.show', $intervention->farmer) : route('interventions.index') }}"
   class="btn">
    {{ $intervention->farmer ? 'View Farmer Profile' : 'View Interventions' }} →
</a>

@endsection