@extends('layouts.app')

@section('title', 'New event – Campus Events Portal')

@section('content')
    <h1>New event</h1>
    <form method="POST" action="{{ route('organizer.events.store') }}" novalidate>
        @csrf
        @include('organizer.events._form')
        <button class="btn btn-primary mt-3">Create event</button>
        <a href="{{ route('organizer.events.index') }}" class="btn btn-link mt-3">Cancel</a>
    </form>
@endsection
