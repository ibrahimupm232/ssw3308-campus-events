<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreRegistrationRequest;
use App\Http\Resources\RegistrationResource;
use App\Models\Event;
use App\Models\Registration;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function index(Request $request): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', Registration::class);

        $items = $request->user()->registrations()->with('event')->latest()->paginate(15);

        return RegistrationResource::collection($items);
    }

    public function store(StoreRegistrationRequest $request, Event $event): JsonResponse
    {
        Gate::forUser($request->user())->authorize('view', $event);

        $registration = $this->registrations->register($event, $request->user(), $request->validated());

        return (new RegistrationResource($registration))
            ->additional(['seats_left' => $this->registrations->seatsLeft($event)])
            ->response()
            ->setStatusCode(201);
    }

    public function show(Registration $registration): RegistrationResource
    {
        Gate::authorize('view', $registration);

        return new RegistrationResource($registration->load('event'));
    }

    public function destroy(Request $request, Registration $registration): JsonResponse
    {
        Gate::authorize('delete', $registration);

        $this->registrations->cancel($registration, $request->user());

        return response()->json(null, 204);
    }
}
