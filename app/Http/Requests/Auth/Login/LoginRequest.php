<?php

namespace App\Http\Requests\Auth\Login;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Http\JsonResponse;

class LoginRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'phone' => ['required', 'string', 'min:10', 'max:16', 'regex:/^(\+62|62|0)8[1-9][0-9]{7,13}$/'],
            'password' => 'required|min:6|max:100',
        ];
    }

    protected function prepareForValidation(): void
    {
        $rawPhone = $this->input('phone');

        if ($rawPhone) {
            $formattedPhone = $rawPhone;
            
            if (str_starts_with($rawPhone, '08')) {
                $formattedPhone = '62' . substr($rawPhone, 1);
            } elseif (str_starts_with($rawPhone, '+62')) {
                $formattedPhone = substr($rawPhone, 1);
            }

            $this->merge([
                'phone' => $formattedPhone,
            ]);
        }
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'phone.required' => 'No Telepon wajib diisi.',
            'phone.min'      => 'No Telepon tidak valid (minimal 10 karakter).',
            'phone.max'      => 'No Telepon maksimal 16 karakter.',
            'phone.regex'    => 'Format No Telepon tidak valid. Gunakan awalan 08, 628, atau +628.',
            
            'password.required' => 'Password wajib diisi.',
            'password.min'      => 'Panjang password minimal 6 karakter.',
            'password.max'      => 'Panjang password maksimal 100 karakter.',
        ];
    }

    /**
     * Handle a failed validation attempt.
     *
     * @param  \Illuminate\Contracts\Validation\Validator  $validator
     * @return void
     *
     * @throws \Illuminate\Http\Exceptions\HttpResponseException
     */
    protected function failedValidation(Validator $validator)
    {

        $errors = $validator->errors();

        $response = [
            'code' => 422,
            'success' => false,
            'message' => $errors->messages()
        ];

        throw new HttpResponseException(
            response()->json($response, 422)
        );
    }
}