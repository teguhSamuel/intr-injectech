<?php

namespace App\Http\Requests\App\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdatePasswordUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'new_password'          => 'required|string|min:6',
            'confirm_new_password'  => 'required|same:new_password',
        ];
    }

    public function messages(): array
    {
        return [
            'new_password.required'         => 'Password baru wajib diisi',
            'new_password.string'           => 'Format password baru tidak valid',
            'new_password.min'              => 'Password minimal harus 6 karakter',
            'confirm_new_password.required' => 'Konfirmasi password baru wajib diisi',
            'confirm_new_password.same'     => 'Konfirmasi password baru tidak sama dengan password baru',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'code' => 422,
                'success' => false,
                'message' => $validator->errors()
            ], 422)
        );
    }
}