<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EditUserProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        $rules = [
            'name' => 'sometimes|required|string|max:255',
            'phone' => 'sometimes|nullable|string|max:20',
            'status' => 'sometimes|boolean',
        ];
        if (auth()->user() && auth()->user()->hasRole('admin')) {
            $rules['email'] = 'sometimes|required|email|unique:users,email,' . $this->route('id');
        }
        if ($this->filled('password')) {
            $rules['password'] = [
                'required',
                'string',
                'min:8',
                'regex:/[a-z]/',
                'regex:/[A-Z]/',
                'regex:/[0-9]/',
                'regex:/[@$!%*#?&_]/',
                'confirmed',
            ];
        }
        // Add image validation
        $rules['image'] = 'sometimes|nullable|image|mimes:jpeg,png,jpg,gif|max:2048';
        // Prevent role change
        $rules['role'] = 'prohibited';
        return $rules;
    }

    public function messages()
    {
        return [
            'password.regex' => 'Password must contain at least one uppercase letter, one lowercase letter, one digit, and one special character.',
            'role.prohibited' => 'Role cannot be changed from this endpoint.',
        ];
    }
}
