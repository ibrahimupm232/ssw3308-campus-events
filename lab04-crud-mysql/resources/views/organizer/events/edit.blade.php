@extends('layouts.app')

@section('title', 'Edit event – Campus Events Portal')

@section('content')
    <h1>Edit event</h1>
    <form method="POST" action="{{ route('organizer.events.update', $event) }}" novalidate>
        @csrf
        @method('PUT')
        @include('organizer.events._form')
        <button class="btn btn-primary mt-3">Save changes</button>
        <a href="{{ route('organizer.events.show', $event) }}" class="btn btn-link mt-3">Cancel</a>
    </form>
@endsection
