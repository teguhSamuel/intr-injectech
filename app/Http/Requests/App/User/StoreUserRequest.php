<?php

namespace App\Http\Requests\App\User;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreUserRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => 'required|string|max:255',
            'phone_number'      => ['required', 'string', 'min:10', 'max:16', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,12}$/','unique:tbl_user,phone_number'],
            'password'          => 'required|string|min:6',
            'confirm_password'  => 'required|same:password',
            'address'           => 'nullable|string',
            'role_id'           => 'required|exists:tbl_role,id',
            'status'            => 'required|string|in:ACTIVE,INACTIVE',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'             => 'Nama lengkap wajib diisi',
            'name.string'               => 'Format nama tidak valid',
            'name.max'                  => 'Nama maksimal 255 karakter',

            'phone_number.required'     => 'Nomor telepon wajib diisi',
            'phone_number.string'       => 'Format nomor telepon tidak valid',
            'phone_number.min'          => 'Nomor telepon minimal 10 karakter',
            'phone_number.max'          => 'Nomor telepon maksimal 16 karakter',
            'phone_number.unique'       => 'Nomor telepon sudah terdaftar',
            'phone_number.regex'        => 'Format nomor telepon tidak valid (harus diawali 08, 628, atau +628)',

            'password.required'         => 'Password wajib diisi',
            'password.string'           => 'Format password tidak valid',
            'password.min'              => 'Password minimal harus 6 karakter',

            'confirm_password.required' => 'Konfirmasi password wajib diisi',
            'confirm_password.same'     => 'Konfirmasi password tidak sama dengan password',

            'address.string'            => 'Format alamat tidak valid',

            'role_id.required'          => 'Role pengguna wajib dipilih',
            'role_id.exists'            => 'Role yang dipilih tidak valid',

            'status.required'           => 'Status wajib diisi',
            'status.in'                 => 'Status tidak valid',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'code'    => 422,
                'success' => false,
                'message' => $validator->errors()
            ], 422)
        );
    }
}