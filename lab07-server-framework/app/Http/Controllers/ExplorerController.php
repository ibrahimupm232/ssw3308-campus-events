<?php

namespace App\Http\Controllers;

use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ExplorerController extends Controller
{
    public function show(): View
    {
        return view('explorer');
    }

    public function events(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'in:'.implode(',', Event::CATEGORIES)],
            'available' => ['nullable', 'boolean'],
            'page' => ['nullable', 'integer', 'min:1'],
        ]);

        $page = Event::published()
            ->withCount('registrations')
            ->when($validated['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($validated['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when($request->boolean('available'), fn ($q) => $q->has('registrations', '<', DB::raw('events.capacity')))
            ->orderBy('starts_at')
            ->paginate(6);

        return response()->json([
            'data' => $page->getCollection()->map(fn (Event $event) => [
                'id' => $event->id,
                'title' => $event->title,
                'description' => $event->description,
                'category' => $event->category,
                'starts_at' => $event->starts_at->toIso8601String(),
                'venue' => $event->venue,
                'capacity' => $event->capacity,
                'seats_left' => $event->seatsLeft(),
            ])->values(),
            'meta' => [
                'current_page' => $page->currentPage(),
                'last_page' => $page->lastPage(),
                'total' => $page->total(),
            ],
        ]);
    }
}
