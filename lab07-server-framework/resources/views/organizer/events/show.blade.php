@extends('layouts.app')

@section('title', $event->title.' – Manage')

@section('content')
    <a href="{{ route('organizer.events.index') }}">&larr; Manage events</a>
    <h1 class="mt-2">{{ $event->title }}</h1>
    <p>{{ $event->description }}</p>
    <dl class="row">
        <dt class="col-sm-3">Category</dt><dd class="col-sm-9">{{ ucfirst($event->category) }}</dd>
        <dt class="col-sm-3">Starts</dt><dd class="col-sm-9">{{ $event->starts_at->format('d M Y, H:i') }}</dd>
        <dt class="col-sm-3">Venue</dt><dd class="col-sm-9">{{ $event->venue }}</dd>
        <dt class="col-sm-3">Status</dt><dd class="col-sm-9">{{ ucfirst($event->status) }}</dd>
        <dt class="col-sm-3">Registered</dt><dd class="col-sm-9">{{ $event->registrations_count }} / {{ $event->capacity }}</dd>
    </dl>

    <a href="{{ route('organizer.events.edit', $event) }}" class="btn btn-outline-secondary">Edit</a>
    <button type="button" class="btn btn-outline-danger" data-bs-toggle="modal" data-bs-target="#deleteModal">Delete</button>

    <h2 class="h4 mt-4">Registrations</h2>
    <ul>
        @forelse ($event->registrations as $registration)
            <li>{{ $registration->name }} — {{ $registration->attendance_mode === 'online' ? 'Online' : 'In person' }}</li>
        @empty
            <li>No registrations yet.</li>
        @endforelse
    </ul>

    <div class="modal fade" id="deleteModal" tabindex="-1" aria-labelledby="deleteModalLabel" aria-hidden="true">
        <div class="modal-dialog">
            <form class="modal-content" method="POST" action="{{ route('organizer.events.destroy', $event) }}">
                @csrf
                @method('DELETE')
                <div class="modal-header">
                    <h2 class="modal-title h5" id="deleteModalLabel">Delete this event?</h2>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <p>“{{ $event->title }}” and its {{ $event->registrations_count }} registration(s) will be permanently deleted.</p>
                </div>
                <div class="modal-footer">
                    <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                    <button type="submit" class="btn btn-danger">Yes, delete</button>
                </div>
            </form>
        </div>
    </div>
@endsection
