<?php

namespace App\Http\Requests\Auth;

use Illuminate\Foundation\Http\FormRequest;

class OtpSendRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'identifier' => ['required', 'string', 'max:190'],
            'channel' => ['nullable', 'in:sms,email'],
            'purpose' => ['nullable', 'in:verification,login,password_reset,phone_verification,email_verification'],
        ];
    }
}
