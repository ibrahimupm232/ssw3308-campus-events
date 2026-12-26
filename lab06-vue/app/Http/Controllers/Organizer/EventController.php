<?php

namespace App\Http\Controllers\Organizer;

use App\Http\Controllers\Controller;
use App\Http\Requests\SaveEventRequest;
use App\Models\Event;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class EventController extends Controller
{
    public function index(Request $request): View
    {
        $events = Event::withCount('registrations')
            ->when($request->string('q')->trim()->toString(), fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when(in_array($request->query('status'), Event::STATUSES, true), fn ($q) => $q->where('status', $request->query('status')))
            ->orderBy('starts_at')
            ->paginate(10)
            ->withQueryString();

        return view('organizer.events.index', ['events' => $events]);
    }

    public function create(): View
    {
        return view('organizer.events.create', ['event' => new Event(['status' => 'draft'])]);
    }

    public function store(SaveEventRequest $request): RedirectResponse
    {
        $event = Event::create($request->validated());

        return redirect()->route('organizer.events.show', $event)->with('success', 'Event created.');
    }

    public function show(Event $event): View
    {
        $event->load('registrations')->loadCount('registrations');

        return view('organizer.events.show', ['event' => $event]);
    }

    public function edit(Event $event): View
    {
        return view('organizer.events.edit', ['event' => $event]);
    }

    public function update(SaveEventRequest $request, Event $event): RedirectResponse
    {
        $event->update($request->validated());

        return redirect()->route('organizer.events.show', $event)->with('success', 'Event updated.');
    }

    public function destroy(Event $event): RedirectResponse
    {
        $event->delete();

        return redirect()->route('organizer.events.index')->with('success', 'Event deleted.');
    }
}
