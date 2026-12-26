<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Campus Events Portal')</title>
    @vite(['resources/js/app.js'])
</head>
<body>
<a class="visually-hidden-focusable" href="#main">Skip to main content</a>
<nav class="navbar navbar-expand-md navbar-dark bg-brand">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('events.index') }}">Campus Events</a>
        <ul class="navbar-nav ms-auto">
            <li class="nav-item"><a class="nav-link" href="{{ route('events.index') }}">Events</a></li>
            <li class="nav-item"><a class="nav-link" href="{{ route('explorer') }}">Explorer</a></li>
            @auth
                @if (auth()->user()->isOrganizer())
                    <li class="nav-item"><a class="nav-link" href="{{ route('organizer.events.index') }}">My events</a></li>
                @else
                    <li class="nav-item"><a class="nav-link" href="{{ route('my.registrations') }}">My registrations</a></li>
                @endif
                <li class="nav-item">
                    <form method="POST" action="{{ route('logout') }}" class="d-inline">
                        @csrf
                        <button class="btn btn-link nav-link">Log out ({{ auth()->user()->name }})</button>
                    </form>
                </li>
            @else
                <li class="nav-item"><a class="nav-link" href="{{ route('login') }}">Log in</a></li>
            @endauth
        </ul>
    </div>
</nav>
<main id="main" class="container py-4">
    @if (session('success'))
        <div class="alert alert-success" role="status">{{ session('success') }}</div>
    @endif
    @yield('content')
</main>
<footer class="bg-body-tertiary py-3">
    <div class="container"><p class="mb-0">Fictional events for SSW3308.</p></div>
</footer>
</body>
</html>
