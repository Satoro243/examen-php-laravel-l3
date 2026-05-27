<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class InitiatePaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isClient();
    }

    public function rules(): array
    {
        return [
            'phone_number' => ['required', 'string', 'regex:/^(\+243|0)[0-9]{9}$/'],
            'payment_method' => ['required', 'in:mpesa,airtel,orange'],
        ];
    }

    public function messages(): array
    {
        return [
            'phone_number.regex' => 'Le numéro doit être un numéro mobile congolais valide.',
        ];
    }
}
