<?php

namespace App\Http\Requests\App\Teacher;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateTeacherRequest extends FormRequest
{
        public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'              => 'required|string|max:255',
            'title'             => 'nullable|string|max:100',
            'subject'           => 'required|string|max:255',
            'education_history' => 'required|string',
            'certification'     => 'nullable|string',
            'photo'             => 'nullable|string',
            'photo_state'       => 'nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'              => 'Nama guru wajib diisi',
            'name.max'                   => 'Nama guru maksimal 255 karakter',
            'title.max'                  => 'Gelar maksimal 100 karakter',
            'subject.required'           => 'Mata pelajaran wajib diisi',
            'education_history.required' => 'Riwayat pendidikan wajib diisi',
            'photo.string'               => 'Format foto tidak valid',
            'photo_state.string'         => 'Format foto tidak valid',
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