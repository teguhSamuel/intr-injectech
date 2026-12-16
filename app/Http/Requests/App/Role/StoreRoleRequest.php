<?php

namespace App\Http\Requests\App\Role;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreRoleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255|unique:tbl_role,name',
            'description' => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama role wajib diisi',
            'name.string'   => 'Format nama role tidak valid',
            'name.max'      => 'Nama role maksimal 255 karakter',
            'name.unique'   => 'Nama role sudah terdaftar, silakan gunakan nama lain',
            
            'description.string' => 'Format deskripsi tidak valid',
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