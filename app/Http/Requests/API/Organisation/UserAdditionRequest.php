<?php

namespace App\Http\Requests\API\Organisation;

use Illuminate\Foundation\Http\FormRequest;

class UserAdditionRequest extends FormRequest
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
            'user_id' => 'nullable|integer|exists:users,id',
            'name' => 'required_without:user_id|nullable|string|max:255',
            'email' => 'required_without:user_id|nullable|email|unique:users,email',
            'organisation_id' => 'required|integer|exists:organisations,id'
        ];
    }
}
