<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Event;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Event::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['required', 'string', 'max:200'],
                'summary' => ['nullable', 'string', 'max:500'],
                'description' => ['nullable', 'string', 'max:20000'],
                'venue_name' => ['nullable', 'string', 'max:200'],
                'venue_address' => ['nullable', 'string', 'max:300'],
            ]),
            'event_type_id' => ['required', 'integer', 'exists:event_types,id'],
            'slug' => ['required', 'string', 'max:200', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', Rule::unique('events', 'slug')],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
            'venue_map_url' => ['nullable', 'url:http,https', 'max:500'],
            'capacity' => ['required', 'integer', 'min:1', 'max:100000'],
            'status' => ['sometimes', Rule::in(Event::STATUSES)],
        ];
    }
}
