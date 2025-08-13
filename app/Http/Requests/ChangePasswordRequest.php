<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ChangePasswordRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Only allow if user is authenticated
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'old_password' => ['required', 'current_password'],
            'password' => [
                'required',
                'string',
                'min:8',              // Minimum 8 characters
                'regex:/[a-z]/',      // At least one lowercase letter
                'regex:/[A-Z]/',      // At least one uppercase letter
                'regex:/[0-9]/',      // At least one digit
                'regex:/[@$!%*#?&_]/', // At least one special character
                'confirmed'           // Must match password_confirmation
            ],
        ];
    }

    public function messages()
    {
        return [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one digit, and one special character.',
            'old_password.current_password' => 'The old password is incorrect.',
        ];
    }
} 