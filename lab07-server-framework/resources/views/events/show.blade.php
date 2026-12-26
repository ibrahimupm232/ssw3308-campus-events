@extends('layouts.app')

@section('title', $event->title.' – Campus Events Portal')

@section('content')
    <a href="{{ route('events.index') }}">&larr; All events</a>
    <h1 class="mt-2">{{ $event->title }}</h1>
    <p class="lead">{{ $event->description }}</p>
    <dl class="row">
        <dt class="col-sm-3">Starts</dt><dd class="col-sm-9">{{ $event->starts_at->format('d M Y, H:i') }}</dd>
        <dt class="col-sm-3">Venue</dt><dd class="col-sm-9">{{ $event->venue }}</dd>
        <dt class="col-sm-3">Seats left</dt><dd class="col-sm-9">{{ $event->seatsLeft() }} of {{ $event->capacity }}</dd>
    </dl>

    @include('registrations._form', ['selected' => $event->id])
@endsection
