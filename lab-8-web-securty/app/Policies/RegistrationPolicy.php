<?php

namespace App\Policies;

use App\Models\Registration;
use App\Models\User;

class RegistrationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isStudent();
    }

    public function view(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id
            || ($user->isOrganizer() && $registration->event->organizer_id === $user->id);
    }

    public function create(User $user): bool
    {
        return $user->isStudent();
    }

    public function delete(User $user, Registration $registration): bool
    {
        return $registration->user_id === $user->id;
    }
}
