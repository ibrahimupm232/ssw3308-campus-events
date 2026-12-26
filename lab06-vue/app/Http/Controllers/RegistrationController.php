<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreRegistrationRequest;
use App\Models\Event;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use RuntimeException;

class RegistrationController extends Controller
{
    public function store(StoreRegistrationRequest $request): View|JsonResponse
    {
        $data = $request->validated();

        try {
            $registration = DB::transaction(function () use ($data) {
                $event = Event::whereKey($data['event_id'])->lockForUpdate()->firstOrFail();

                if ($event->registrations()->count() >= $event->capacity) {
                    throw ValidationException::withMessages(['event_id' => 'This event is full.']);
                }

                $registration = $event->registrations()->create($data);

                if ($event->registrations()->count() > $event->capacity) {
                    throw new RuntimeException('Capacity exceeded.');
                }

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            throw ValidationException::withMessages(['email' => 'This email is already registered for this event.']);
        }

        if ($request->expectsJson()) {
            return response()->json([
                'data' => ['id' => $registration->id, 'event_id' => $registration->event_id],
                'seats_left' => $registration->event->seatsLeft(),
            ], 201);
        }

        return view('registrations.confirmation', [
            'registration' => $registration,
            'event' => $registration->event,
        ]);
    }
}
