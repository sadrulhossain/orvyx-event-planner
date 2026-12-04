<?php

namespace App\Http\Requests\Api\V1;

use App\Models\TicketType;
use App\Support\Bilingual;
use Illuminate\Foundation\Http\FormRequest;

class StoreTicketTypeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('create', TicketType::class) ?? false;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            ...Bilingual::rules([
                'name' => ['required', 'string', 'max:100'],
                'description' => ['nullable', 'string', 'max:1000'],
            ]),
            'event_id' => ['required', 'integer', 'exists:events,id'],
            'price' => ['required', 'numeric', 'min:0', 'max:99999999'],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
            'sales_start_at' => ['nullable', 'date'],
            'sales_end_at' => ['nullable', 'date', 'after:sales_start_at'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:65535'],
        ];
    }
}
