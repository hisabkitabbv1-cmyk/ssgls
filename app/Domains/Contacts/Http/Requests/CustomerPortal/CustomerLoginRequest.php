<?php

namespace App\Domains\Contacts\Http\Requests\CustomerPortal;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape check for the portal login form.
 *
 * Deliberately loose: the identifier only has to be text, not to look like an
 * email, so a contact can sign in with either email or mobile number.
 * Whether the pair is correct is settled by the controller, not here.
 */
class CustomerLoginRequest extends FormRequest
{
    /**
     * The login form is open to anyone standing in front of the portal.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Trim surrounding whitespace without imposing phone formatting rules.
     */
    protected function prepareForValidation(): void
    {
        $this->merge([
            'login' => trim((string) $this->input('login')),
        ]);
    }

    /**
     * Both fields are mandatory, and both must be textual.
     */
    public function rules(): array
    {
        return [
            'login' => 'required|string',
            'password' => 'required|string',
        ];
    }
}
