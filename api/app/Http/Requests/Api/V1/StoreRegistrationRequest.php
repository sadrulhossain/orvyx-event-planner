<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Public registration form. Anonymous; the honeypot field `website` must stay empty. */
class StoreRegistrationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /** @return array<string, mixed> */
    public function rules(): array
    {
        return [
            'ticket_type_id' => ['required', 'integer'],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['required', 'string', 'max:30', 'regex:/^[0-9+()\-\s]{6,30}$/'],
            'email' => ['required', 'email:rfc', 'max:190'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10'],
            'join_waitlist' => ['sometimes', 'boolean'],
            'lang' => ['nullable', 'string', Rule::in(config('locales.supported'))],
            'website' => ['prohibited'],
        ];
    }
}
