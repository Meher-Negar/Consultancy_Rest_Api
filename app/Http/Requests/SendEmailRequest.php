<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SendEmailRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'recipient_id' => 'required|exists:users,id',
            'subject' => 'required|string|max:255',
            'body' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_id.required' => 'The recipient ID is required.',
            'recipient_id.exists' => 'The recipient does not exist.',
            'subject.required' => 'The subject is required.',
            'subject.max' => 'The subject cannot exceed 255 characters.',
            'body.required' => 'The email body is required.',
        ];
    }
}
