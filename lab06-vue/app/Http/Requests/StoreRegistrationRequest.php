<?php

namespace App\Http\Requests;

use App\Models\Registration;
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
            'email' => [
                'required', 'email', 'max:255',
                Rule::unique('registrations')->where('event_id', $this->integer('event_id')),
            ],
            'event_id' => ['required', 'integer', Rule::exists('events', 'id')->where('status', 'published')],
            'attendance_mode' => ['required', Rule::in(Registration::MODES)],
            'terms' => ['accepted'],
        ];
    }

    public function messages(): array
    {
        return [
            'terms.accepted' => 'You must accept the event terms.',
            'email.unique' => 'This email is already registered for this event.',
            'event_id.exists' => 'Please choose an open event.',
        ];
    }
}
