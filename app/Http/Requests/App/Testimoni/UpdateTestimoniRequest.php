<?php

namespace App\Http\Requests\App\Testimoni;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateTestimoniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $testimoniId = $this->route('id');

        return [
            'alumni_id' => 'required|exists:tbl_alumni,id',
            'quote' => 'required|string',
            'video_state'     => 'required|string|in:KEEP,NEW',
            'video'           => 'required_if:video_state,NEW|nullable|string',
            'order_view'  => [
                'required',
                'integer',
                Rule::unique('tbl_testimoni', 'order_view')->ignore($testimoniId),
            ],
            'is_publish' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'alumni_id.required' => 'Alumni wajib dipilih',
            'alumni_id.exists' => 'Alumni yang dipilih tidak terdaftar',
            'quote.required' => 'Quote testimoni wajib diisi',
            'video_state.required'  => 'Video tidak valid.',
            'video_state.in'        => 'Video tidak valid.',
            'video.required_if'     => 'Silahkan upload video terlebih dahulu.',
            'video.string'          => 'Format video tidak valid.',
            'order_view.required' => 'Urutan Tampil wajib diisi',
            'order_view.integer' => 'Urutan Tampil harus berupa angka',
            'order_view.unique' => 'Urutan Tampil sudah digunakan, silakan pilih angka lain',
            'is_publish.required' => 'Status publish wajib diisi',
            'is_publish.in' => 'Status publish tidak valid',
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