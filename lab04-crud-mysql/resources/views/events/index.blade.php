@extends('layouts.app')

@section('content')
    <h1 class="mb-3">Upcoming events</h1>

    <form method="GET" action="{{ route('events.index') }}" class="row g-2 mb-4" role="search">
        <div class="col-sm-6">
            <label for="q" class="visually-hidden">Search events</label>
            <input id="q" name="q" type="search" class="form-control" placeholder="Search by title" value="{{ request('q') }}">
        </div>
        <div class="col-sm-4">
            <label for="category" class="visually-hidden">Category</label>
            <select id="category" name="category" class="form-select">
                <option value="">All categories</option>
                @foreach (\App\Models\Event::CATEGORIES as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ ucfirst($category) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-sm-2"><button class="btn btn-outline-primary w-100">Filter</button></div>
    </form>

    @if ($events->isEmpty())
        <p>No events match your filters.</p>
    @endif

    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-4">
        @foreach ($events as $event)
            <div class="col">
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
