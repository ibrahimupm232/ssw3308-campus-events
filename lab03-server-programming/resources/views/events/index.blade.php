@extends('layouts.app')

@section('content')
    <h1 class="mb-4">Upcoming events</h1>
    <div class="row row-cols-1 row-cols-md-2 row-cols-lg-3 g-4 mb-5">
        @foreach ($events as $event)
            <div class="col">
                <article class="card h-100">
                    <div class="card-body">
                        <h2 class="h5 card-title">{{ $event['title'] }}</h2>
                        <p class="card-text">{{ $event['description'] }}</p>
                        <a href="{{ route('events.show', $event['id']) }}" class="btn btn-sm btn-primary">Details</a>
                    </div>
                    <div class="card-footer text-body-secondary">{{ $event['starts_at'] }} · {{ $event['venue'] }}</div>
                </article>
            </div>
        @endforeach
    </div>

    @include('registrations._form')
@endsection
