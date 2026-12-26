<?php

namespace App\Http\Requests;

use App\Support\EventCatalog;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'email' => ['required', 'email', 'max:255'],
            'event_id' => ['required', 'integer', Rule::in(EventCatalog::ids())],
            'attendance_mode' => ['required', Rule::in(['in_person', 'online'])],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'terms.accepted' => 'You must accept the event terms.',
        ];
    }
}
