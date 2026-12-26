<?php

namespace App\Services;

use App\Exceptions\RegistrationConflictException;
use App\Models\Event;
use App\Models\Registration;
use App\Models\User;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use RuntimeException;

class RegistrationService
{
    public function register(Event $event, User $user, array $data): Registration
    {
        try {
            $registration = DB::transaction(function () use ($event, $user, $data) {
                $locked = Event::whereKey($event->getKey())->lockForUpdate()->firstOrFail();

                if ($locked->status !== 'published') {
                    throw RegistrationConflictException::closed();
                }

                if ($locked->registrations()->where('user_id', $user->id)->exists()) {
                    throw RegistrationConflictException::duplicate();
                }

                if ($locked->registrations()->count() >= $locked->capacity) {
                    throw RegistrationConflictException::full();
                }

                $registration = $locked->registrations()->create([
                    'user_id' => $user->id,
                    'name' => $data['name'],
                    'email' => $user->email,
                    'attendance_mode' => $data['attendance_mode'],
                ]);

                if ($locked->registrations()->count() > $locked->capacity) {
                    throw new RuntimeException('Capacity exceeded.');
                }

                return $registration;
            });
        } catch (UniqueConstraintViolationException) {
            throw RegistrationConflictException::duplicate();
        }

        Log::info('registration.created', [
            'user_id' => $user->id,
            'event_id' => $event->getKey(),
            'registration_id' => $registration->id,
        ]);

        return $registration;
    }

    public function cancel(Registration $registration, User $actor): void
    {
        $registration->delete();

        Log::info('registration.cancelled', [
            'user_id' => $actor->id,
            'event_id' => $registration->event_id,
            'registration_id' => $registration->id,
        ]);
    }

    public function seatsLeft(Event $event): int
    {
        return max(0, $event->capacity - $event->registrations()->count());
    }
}
