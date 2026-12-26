<?php

namespace App\Exceptions;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use RuntimeException;

class RegistrationConflictException extends RuntimeException
{
    public static function full(): self
    {
        return new self('This event is full.');
    }

    public static function duplicate(): self
    {
        return new self('You are already registered for this event.');
    }

    public static function closed(): self
    {
        return new self('This event is not open for registration.');
    }

    public function render(Request $request): JsonResponse|RedirectResponse|null
    {
        if ($request->is('api/*') || $request->expectsJson()) {
            return null;
        }

        return back()->withInput()->withErrors(['event_id' => $this->getMessage()]);
    }
}
