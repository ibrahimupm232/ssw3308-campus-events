@extends('layouts.app')

@section('title', $event['title'].' – Campus Events Portal')

@section('content')
    <a href="{{ route('events.index') }}">&larr; All events</a>
    <h1 class="mt-2">{{ $event['title'] }}</h1>
    <p class="lead">{{ $event['description'] }}</p>
    <dl class="row">
        <dt class="col-sm-3">Starts</dt><dd class="col-sm-9">{{ $event['starts_at'] }}</dd>
        <dt class="col-sm-3">Venue</dt><dd class="col-sm-9">{{ $event['venue'] }}</dd>
        <dt class="col-sm-3">Capacity</dt><dd class="col-sm-9">{{ $event['capacity'] }}</dd>
    </dl>

    @include('registrations._form', ['selected' => $event['id']])
@endsection
