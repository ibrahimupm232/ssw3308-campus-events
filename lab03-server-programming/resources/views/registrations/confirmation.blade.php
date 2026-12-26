@extends('layouts.app')

@section('title', 'Registration received – Campus Events Portal')

@section('content')
    <div class="alert alert-success" role="status">
        <h1 class="h3">Registration received</h1>
        <p class="mb-0">Thank you, {{ $registration['name'] }}. You are registered for
            <strong>{{ $event['title'] }}</strong>
            ({{ $registration['attendance_mode'] === 'online' ? 'online' : 'in person' }}).
            A confirmation would be sent to {{ $registration['email'] }}.</p>
    </div>
    <a href="{{ route('events.index') }}" class="btn btn-outline-primary">Back to events</a>
@endsection
