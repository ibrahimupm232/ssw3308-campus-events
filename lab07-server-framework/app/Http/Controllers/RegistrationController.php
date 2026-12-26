<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use App\Services\RegistrationService;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class RegistrationController extends Controller
{
    public function __construct(private readonly RegistrationService $registrations) {}

    public function store(StoreRegistrationRequest $request): View|JsonResponse
    {
        $event = Event::findOrFail($request->validated('event_id'));
        $registration = $this->registrations->register($event, $request->user(), $request->validated());

        if ($request->expectsJson()) {
            return response()->json([
                'data' => ['id' => $registration->id, 'event_id' => $registration->event_id],
                'seats_left' => $this->registrations->seatsLeft($event),
            ], 201);
        }

        return view('registrations.confirmation', ['registration' => $registration, 'event' => $event]);
    }
}
