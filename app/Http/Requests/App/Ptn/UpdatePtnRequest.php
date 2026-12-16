<?php

namespace App\Http\Requests\App\Ptn;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdatePtnRequest extends FormRequest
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
            'logo_state' => 'required|string|in:KEEP,NEW',
            'logo' => 'required_if:logo_state,NEW|nullable|string',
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
            'logo_state.required' => 'Silahkan upload logo ptn',
            'logo_state.in' => 'Silahkan upload logo ptn',
            'logo.required_if' => 'Silahkan upload logo ptn',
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