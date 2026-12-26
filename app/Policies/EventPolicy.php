<?php

namespace App\Policies;

use App\Models\Event;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class EventPolicy
{
    public function viewAny(?User $user): bool
    {
        return true;
    }

    public function view(?User $user, Event $event): Response
    {
        if ($event->status === 'published' || ($user && $this->owns($user, $event))) {
            return Response::allow();
        }

        return Response::denyAsNotFound();
    }

    public function manage(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function create(User $user): bool
    {
        return $user->isOrganizer();
    }

    public function update(User $user, Event $event): bool
    {
        return $this->owns($user, $event);
    }

    public function delete(User $user, Event $event): bool
    {
        return $this->owns($user, $event);
    }

    private function owns(User $user, Event $event): bool
    {
        return $user->isOrganizer() && $event->organizer_id === $user->id;
    }
}
