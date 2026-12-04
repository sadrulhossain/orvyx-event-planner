<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

/** Public enquiry form for a custom event. Anonymous; the honeypot field `website` must stay empty. */
class StoreEnquiryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email' => ['nullable', 'email:rfc', 'max:190'],
            'event_type_id' => ['nullable', 'integer', 'exists:event_types,id'],
            'event_date' => ['nullable', 'date', 'after_or_equal:today'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:100000'],
            'budget' => ['nullable', 'integer', 'min:0', 'max:1000000000'],
            'message' => ['required', 'string', 'max:3000'],
            'website' => ['prohibited'],
        ];
    }
}
