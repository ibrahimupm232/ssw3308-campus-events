<?php

namespace App\Http\Requests;

use App\Models\Event;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListEventsRequest extends FormRequest
{
    public const SORTS = ['starts_at', '-starts_at', 'title', '-title', 'capacity', '-capacity'];

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'filter' => ['sometimes', 'array:q,category,available'],
            'filter.q' => ['nullable', 'string', 'max:100'],
            'filter.category' => ['nullable', Rule::in(Event::CATEGORIES)],
            'filter.available' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(self::SORTS)],
            'page' => ['nullable', 'integer', 'min:1'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return ['sort.in' => 'Unsupported sort field. Allowed: '.implode(', ', self::SORTS).'.'];
    }
}
