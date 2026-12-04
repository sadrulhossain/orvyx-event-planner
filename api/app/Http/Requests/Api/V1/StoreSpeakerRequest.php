<?php

namespace App\Http\Requests\Api\V1;

use App\Models\Speaker;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;

class StoreSpeakerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', Speaker::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'name' => ['required', 'string', 'max:150'],
                'role' => ['nullable', 'string', 'max:150'],
                'bio' => ['nullable', 'string', 'max:3000'],
            ]),
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
