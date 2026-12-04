<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Event;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('event')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['sometimes', 'required', 'string', 'max:200'],
                'summary' => ['sometimes', 'nullable', 'string', 'max:500'],
                'description' => ['sometimes', 'nullable', 'string', 'max:20000'],
                'venue_name' => ['sometimes', 'nullable', 'string', 'max:200'],
                'venue_address' => ['sometimes', 'nullable', 'string', 'max:300'],
            ]),
            'event_type_id' => ['sometimes', 'required', 'integer', 'exists:event_types,id'],
            'slug' => ['sometimes', 'required', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('events', 'slug')->ignore($this->route('event'))],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['sometimes', 'required', 'date', 'after:'.($this->input('starts_at') ?? $this->route('event')->starts_at)],
            'venue_map_url' => ['sometimes', 'nullable', 'url:http,https', 'max:500'],
            'capacity' => ['sometimes', 'required', 'integer', 'min:1', 'max:100000'],
            'status' => ['sometimes', Rule::in(Event::STATUSES)],
        ];
    }
}
