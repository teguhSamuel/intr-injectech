<?php

namespace App\Http\Requests\App\Testimoni;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreTestimoniRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'alumni_id' => 'required|exists:tbl_alumni,id',
            'quote' => 'required|string',
            'video' => 'required|string',
            'order_view' => 'required|integer|unique:tbl_testimoni,order_view',
            'is_publish' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'alumni_id.required' => 'Alumni wajib dipilih',
            'alumni_id.exists' => 'Alumni yang dipilih tidak terdaftar',
            'quote.required' => 'Quote testimoni wajib diisi',
            'video.required' => 'Video testimoni wajib diupload',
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