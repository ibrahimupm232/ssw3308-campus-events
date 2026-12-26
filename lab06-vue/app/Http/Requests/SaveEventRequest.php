<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $event = $this->route('event');
        $minCapacity = $event instanceof Event ? max(1, $event->registrations()->count()) : 1;

        return [
            'title' => ['required', 'string', 'min:3', 'max:150'],
            'description' => ['required', 'string', 'max:2000'],
            'category' => ['required', Rule::in(Event::CATEGORIES)],
            'starts_at' => ['required', 'date', 'after:now'],
            'venue' => ['required', 'string', 'max:120'],

            'capacity' => ['required', 'integer', "min:{$minCapacity}", 'max:5000'],
            'status' => ['required', Rule::in(Event::STATUSES)],
        ];
    }
}
