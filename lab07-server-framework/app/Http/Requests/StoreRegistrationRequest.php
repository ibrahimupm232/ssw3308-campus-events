<?php

namespace App\Http\Requests;

use App\Models\Registration;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Registration::class) ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'attendance_mode' => ['required', Rule::in(Registration::MODES)],
            'terms' => ['accepted'],
        ];

        if (! $this->route('event')) {
            $rules['event_id'] = ['required', 'integer', Rule::exists('events', 'id')->where('status', 'published')];
        }

        return $rules;
    }

    public function messages(): array
    {
        return [
            'terms.accepted' => 'You must accept the event terms.',
            'event_id.exists' => 'Please choose an open event.',
        ];
    }
}
