<?php

namespace App\Http\Requests\App\Faq;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateFaqRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $galleryId = $this->route('id');

        return [
            'category'          => 'required|string|max:255',
            'question'          => 'required|string|max:255',
            'answer'            => 'required|string|max:2048',
            'order_view'        => [
                'required',
                'integer',
                Rule::unique('tbl_faq', 'order_view')->ignore($galleryId),
            ],
            'is_publish'        => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'question.required'             => 'Pertanyaan wajib diisi',
            'question.max'                  => 'Pertanyaan maksimal 255 karakter',
            'answer.required'               => 'Jawaban wajib diisi',
            'answer.max'                    => 'Jawaban maksimal 2048 karakter',
            'category.required'             => 'Kategori wajib diisi',
            'category.max'                  => 'Kategori maksimal 255 karakter',
            'order_view.required'            => 'Urutan tampilan wajib diisi',
            'order_view.integer'            => 'Urutan tampilan harus berupa angka',
            'order_view.min'                => 'Urutan tampilan minimal bernilai 1',
            'order_view.unique'             => 'Urutan tampilan ini sudah digunakan, silakan pilih nomor lain',
            'show_on_landing_page.required' => 'Status publish wajib diisi',
            'show_on_landing_page.in'       => 'Status publish tidak valid',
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