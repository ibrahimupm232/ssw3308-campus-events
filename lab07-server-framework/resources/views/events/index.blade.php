@extends('layouts.app')

@section('content')
    <h1 class="mb-3">Upcoming events</h1>

    <form method="GET" action="{{ route('events.index') }}" class="row g-2 mb-2" role="search" data-event-filter>
        <div class="col-sm-6">
            <label for="q" class="visually-hidden">Search events</label>
            <input id="q" name="q" type="search" class="form-control" placeholder="Search by title" value="{{ request('q') }}">
        </div>
        <div class="col-sm-3">
            <label for="category" class="visually-hidden">Category</label>
            <select id="category" name="category" class="form-select">
                <option value="">All categories</option>
                @foreach (\App\Models\Event::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ ucfirst($category) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-2 d-flex align-items-center">
            <div class="form-check">
                <input class="form-check-input" type="checkbox" id="available" name="available" value="1" @checked(request()->boolean('available'))>
                <label class="form-check-label" for="available">Seats available</label>
            </div>
        </div>
        <div class="col-sm-1"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>

    <p class="text-body-secondary" role="status" aria-live="polite" data-filter-status>{{ $events->count() }} events shown</p>
    <p data-filter-empty @if ($events->isNotEmpty()) hidden @endif>No events match your filters.</p>

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
        @foreach ($events as $event)
            <div class="col" data-event-card data-title="{{ $event->title }}" data-category="{{ $event->category }}" data-seats="{{ $event->seatsLeft() }}">
                <article class="card h-100">
                    <div class="card-body">
                        <span class="badge text-bg-light border">{{ ucfirst($event->category) }}</span>
                        @if ($event->seatsLeft() === 0)
                            <span class="badge text-bg-secondary">Full</span>
                        @else
                            <span class="badge text-bg-success">{{ $event->seatsLeft() }} seats left</span>
                        @endif
                        <h2 class="h5 card-title mt-2">{{ $event->title }}</h2>
                        <p class="card-text">{{ $event->description }}</p>
                        <a href="{{ route('events.show', $event) }}" class="btn btn-sm btn-primary">Details</a>
                    </div>
                    <div class="card-footer text-body-secondary">{{ $event->starts_at->format('d M Y, H:i') }} · {{ $event->venue }}</div>
                </article>
            </div>
        @endforeach
    </div>

    {{ $events->links('pagination::bootstrap-5') }}
@endsection
