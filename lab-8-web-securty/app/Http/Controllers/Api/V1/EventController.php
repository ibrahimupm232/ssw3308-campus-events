<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\ListEventsRequest;
use App\Http\Requests\SaveEventRequest;
use App\Http\Resources\EventResource;
use App\Models\Event;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

class EventController extends Controller
{
    public function index(ListEventsRequest $request): AnonymousResourceCollection
    {
        $filter = $request->validated('filter', []);
        $sort = $request->validated('sort') ?? 'starts_at';

        $events = Event::published()
            ->withCount('registrations')
            ->when($filter['q'] ?? null, fn ($q, $term) => $q->where('title', 'like', "%{$term}%"))
            ->when($filter['category'] ?? null, fn ($q, $category) => $q->where('category', $category))
            ->when(filter_var($filter['available'] ?? false, FILTER_VALIDATE_BOOL), fn ($q) => $q->has('registrations', '<', DB::raw('events.capacity')))
            ->orderBy(ltrim($sort, '-'), str_starts_with($sort, '-') ? 'desc' : 'asc')
            ->orderBy('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return EventResource::collection($events);
    }

    public function show(Request $request, Event $event): EventResource
    {
        Gate::forUser($request->user('sanctum'))->authorize('view', $event);

        return new EventResource($event->loadCount('registrations')->load('organizer'));
    }

    public function store(SaveEventRequest $request): JsonResponse
    {
        $event = $request->user()->events()->create($request->validated());
        Log::info('event.created', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return (new EventResource($event))->response()->setStatusCode(201);
    }

    public function update(SaveEventRequest $request, Event $event): EventResource
    {
        $event->update($request->validated());
        Log::info('event.updated', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return new EventResource($event);
    }

    public function destroy(Request $request, Event $event): JsonResponse
    {
        Gate::authorize('delete', $event);

        $event->delete();
        Log::info('event.deleted', ['user_id' => $request->user()->id, 'event_id' => $event->id]);

        return response()->json(null, 204);
    }
}
