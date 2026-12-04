<?php

namespace App\Http\Requests\Api\V1;

use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEventSessionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('update', $this->route('event_session')) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'title' => ['sometimes', 'required', 'string', 'max:200'],
                'description' => ['sometimes', 'nullable', 'string', 'max:3000'],
                'room' => ['sometimes', 'nullable', 'string', 'max:100'],
            ]),
            'speaker_id' => ['nullable', 'integer', Rule::exists('speakers', 'id')->where('event_id', $this->route('event_session')->event_id)],
            'starts_at' => ['sometimes', 'required', 'date'],
            'ends_at' => ['sometimes', 'required', 'date', 'after:'.($this->input('starts_at') ?? $this->route('event_session')->starts_at)],
        ];
    }
}
