@extends('layouts.app')

@section('title', 'Not found – Campus Events Portal')

@section('content')
    <h1>Event not found</h1>
    <p>We could not find that page or event. It may have been removed.</p>
    <a href="{{ route('events.index') }}" class="btn btn-primary">See all events</a>
@endsection
