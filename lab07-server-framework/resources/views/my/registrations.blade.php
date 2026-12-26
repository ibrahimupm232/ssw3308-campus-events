@extends('layouts.app')

@section('title', 'My registrations – Campus Events Portal')

@section('content')
    <h1 class="mb-3">My registrations</h1>
    @if ($registrations->isEmpty())
        <p>You have not registered for any events yet. <a href="{{ route('events.index') }}">Browse events</a>.</p>
    @else
        <ul class="list-group">
            @foreach ($registrations as $registration)
                <li class="list-group-item d-flex justify-content-between">
                    <span><a href="{{ route('events.show', $registration->event) }}">{{ $registration->event->title }}</a>
                        <span class="text-body-secondary">· {{ $registration->event->starts_at->format('d M Y, H:i') }}</span></span>
                    <span class="badge text-bg-light border">{{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</span>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
