@extends('layouts.app')

@section('title', 'Manage events – Campus Events Portal')

@section('content')
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h1 class="mb-0">Manage events</h1>
        <a href="{{ route('organizer.events.create') }}" class="btn btn-primary">New event</a>
    </div>

    <form method="GET" class="row g-2 mb-3" role="search">
        <div class="col-sm-6"><label for="q" class="visually-hidden">Search</label>
            <input id="q" name="q" type="search" class="form-control" placeholder="Search by title" value="{{ request('q') }}"></div>
        <div class="col-sm-4"><label for="status" class="visually-hidden">Status</label>
            <select id="status" name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach (\App\Models\Event::STATUSES as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select></div>
        <div class="col-sm-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>

    <div class="table-responsive">
        <table class="table table-striped align-middle">
            <thead><tr><th scope="col">Title</th><th scope="col">Starts</th><th scope="col">Status</th><th scope="col">Registered</th><th scope="col"><span class="visually-hidden">Actions</span></th></tr></thead>
            <tbody>
            @forelse ($events as $event)
                <tr>
                    <td><a href="{{ route('organizer.events.show', $event) }}">{{ $event->title }}</a></td>
                    <td>{{ $event->starts_at->format('d M Y H:i') }}</td>
                    <td>{{ ucfirst($event->status) }}</td>
                    <td>{{ $event->registrations_count }} / {{ $event->capacity }}</td>
                    <td class="text-end"><a href="{{ route('organizer.events.edit', $event) }}" class="btn btn-sm btn-outline-secondary">Edit</a></td>
                </tr>
            @empty
                <tr><td colspan="5">No events found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
    {{ $events->links('pagination::bootstrap-5') }}
@endsection
