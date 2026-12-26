<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::published()
            ->withCount('registrations')
            ->when($request->string('q')->trim()->toString(), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when(in_array($request->query('category'), Event::CATEGORIES, true), fn ($q) => $q->where('category', $request->query('category')))
            ->when($request->boolean('available'), fn ($q) => $q->has('registrations', '<', DB::raw('events.capacity')))
            ->orderBy('starts_at')
            ->paginate(9)
            ->withQueryString();

        return view('events.index', ['events' => $events]);
    }

    public function show(Event $event): View
    {
        abort_unless($event->status === 'published', 404);

        $event->loadCount('registrations');

        return view('events.show', ['event' => $event]);
    }

    public function availability(Event $event): JsonResponse
    {
        abort_unless($event->status === 'published', 404);

        $registered = $event->registrations()->count();

        return response()->json([
            'id' => $event->id,
            'capacity' => $event->capacity,
            'registered' => $registered,
            'seats_left' => max(0, $event->capacity - $registered),
        ]);
    }
}
