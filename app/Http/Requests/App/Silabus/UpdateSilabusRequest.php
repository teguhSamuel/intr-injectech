<?php

namespace App\Http\Requests\App\Silabus;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateSilabusRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'        => 'required|string|max:255',
            'description' => 'nullable|string',
            'teacher_id'  => 'required|integer|exists:tbl_teacher,id',
            'treatments'  => 'required|array|min:1',
            'treatments.*'=> 'required',
            'is_active'   => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'         => 'Nama program wajib diisi',
            'name.string'           => 'Nama program tidak valid',
            'name.max'              => 'Nama program maksimal 255 karakter',
            'teacher_id.required'   => 'Guru penanggung jawab wajib dipilih',
            'teacher_id.integer'    => 'Guru penanggung jawab tidak valid',
            'teacher_id.exists'     => 'Guru penanggung jawab tidak valid',
            'treatments.required'   => 'Daftar treatment tidak boleh kosong',
            'treatments.array'      => 'Format treatment tidak valid',
            'treatments.min'        => 'Minimal harus ada 1 treatment',
            'treatments.*.required' => 'Treatment tidak boleh kosong',
            'is_active.required'    => 'Status program wajib diisi',
            'is_active.in'          => 'Status program tidak valid',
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