<?php

namespace App\Http\Requests\Api\V1;

use App\Models\EventSession;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEventSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', EventSession::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['required', 'string', 'max:200'],
                'description' => ['nullable', 'string', 'max:3000'],
                'room' => ['nullable', 'string', 'max:100'],
            ]),
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'speaker_id' => ['nullable', 'integer', Rule::exists('speakers', 'id')->where('event_id', $this->input('event_id'))],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['required', 'date', 'after:starts_at'],
        ];
    }
}
