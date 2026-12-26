@extends('layouts.app')

@section('title', 'Event explorer – Campus Events Portal')

@section('content')
    <h1 class="mb-3">Event explorer</h1>

    <div id="event-explorer"
         data-api-base="{{ url('/explorer') }}"
         data-categories='@json(\App\Models\Event::CATEGORIES)'>
        <noscript>
            <p>The explorer needs JavaScript. <a href="{{ route('events.index') }}">Browse the standard event list</a> instead.</p>
        </noscript>
    </div>
@endsection
