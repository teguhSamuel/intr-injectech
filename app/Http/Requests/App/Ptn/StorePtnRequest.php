<?php

namespace App\Http\Requests\App\Ptn;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StorePtnRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'slang' => 'required|string|max:255',
            'category' => 'required|string|in:TOP 3,FAVORIT,NEGERI',
            'logo' => 'required|string',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap PTN wajib diisi',
            'name.max' => 'Nama lengkap PTN maksimal 255 karakter',
            'slang.required' => 'Singkatan wajib diisi',
            'slang.max' => 'Singkatan maksimal 255 karakter',
            'category.required' => 'Kategori wajib dipilih',
            'category.in' => 'Kategori tidak valid',
            'logo.required' => 'Silahkan upload logo ptn',
            'logo.string' => 'Format logo tidak valid',
        ];
    }

    protected function failedValidation(Validator $validator)
    {
        throw new HttpResponseException(
            response()->json([
                'code'      => 422,
                'success'   => false,
                'message'   => $validator->errors()
            ], 422)
        );
    }
}