<?php

namespace App\Http\Requests\App\Alumni;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateAlumniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => 'required|string|max:255',
            'graduation_year' => 'required|digits:4|integer|min:1900|max:' . date('Y'),
            'admission_path' => 'required|string|in:SNBP,SNBT,MANDIRI,PRESTASI',
            'ptn_id' => 'required|exists:tbl_ptn,id',
            'major' => 'required|string|max:255',
            'show_on_landing' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama lengkap wajib diisi',
            'name.max' => 'Nama lengkap maksimal 255 karakter',
            'graduation_year.required' => 'Tahun lulus wajib diisi',
            'graduation_year.digits' => 'Tahun lulus harus 4 digit',
            'graduation_year.max' => 'Tahun lulus tidak boleh lebih dari tahun sekarang',
            'admission_path.required' => 'Jalur masuk wajib dipilih',
            'admission_path.in' => 'Jalur masuk tidak valid',
            'ptn_id.required' => 'PTN wajib dipilih',
            'ptn_id.exists' => 'PTN yang dipilih tidak terdaftar',
            'major.required' => 'Jurusan wajib diisi',
            'major.max' => 'Jurusan maksimal 255 karakter',
            'show_on_landing.required' => 'Status landung page wajib diisi',
            'show_on_landing.in' => 'Status landing page tidak valid',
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