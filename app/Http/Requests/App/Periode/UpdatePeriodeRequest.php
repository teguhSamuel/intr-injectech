<?php

namespace App\Http\Requests\App\Periode;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdatePeriodeRequest extends FormRequest
{
        public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => 'required|string|max:255',
            'academic_year' => ['required', 'string', 'regex:/^\d{4}\/\d{4}$/'],
            'start_date'    => 'required|date',
            'end_date'      => 'required|date|after_or_equal:start_date',
            'is_active'     => 'required|in:0,1',
            'total_quota'   => 'required|min:1|numeric',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'          => 'Nama periode / gelombang wajib diisi',
            'name.max'               => 'Nama periode / gelombang maksimal 255 karakter',
            'academic_year.required' => 'Tahun ajaran wajib diisi',
            'academic_year.regex'    => 'Format tahun ajaran harus YYYY/YYYY (contoh: 2027/2028)',
            'start_date.required'    => 'Tanggal buka wajib diisi',
            'start_date.date'        => 'Format tanggal buka tidak valid',
            'end_date.required'      => 'Tanggal tutup wajib diisi',
            'end_date.date'          => 'Format tanggal tutup tidak valid',
            'end_date.after_or_equal'=> 'Tanggal tutup tidak boleh lebih awal dari tanggal buka',
            'is_active.required'     => 'Status aktif wajib diisi',
            'is_active.in'           => 'Status aktif tidak valid',
            'total_quota.required'   => 'Kuota Total Kursi wajib diisi',
            'total_quota.numeric'    => 'Kuota Total Kursi tidak valid',
            'total_quota.min'        => 'Kuota Total Kursi minimal 1',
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