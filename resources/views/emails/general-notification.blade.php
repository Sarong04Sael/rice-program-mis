@extends('emails.layout')

@section('content')

<span class="badge badge-general">Notification</span>

<h2>{{ $title }}</h2>

<p>{{ $content }}</p>

<p style="margin-top: 20px; color: #9ca3af; font-size: 12px">
    This message was sent from the Rice Program MIS system
    by an administrator.
</p>

@endsection