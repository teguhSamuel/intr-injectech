<?php

namespace App\Http\Requests\App\Bank;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateBankRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $bankId = $this->route('id');
        
        return [
            'name'                 => 'required|string|max:255',
            'no_rek'               => 'required|string|max:255',
            'author'               => 'required|string|max:255',
            'logo'                 => 'nullable|string',
            'logo_state'           => 'nullable|string',
            'order_view'           => [
                'required',
                'integer',
                'min:1',
                Rule::unique('tbl_bank', 'order_view')->ignore($bankId),
            ],
            'show_on_landing_page' => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                 => 'Nama bank wajib diisi',
            'name.max'                      => 'Nama bank maksimal 255 karakter',
            'no_rek.required'               => 'Nomor rekening wajib diisi',
            'no_rek.max'                    => 'Nomor rekening maksimal 255 karakter',
            'author.required'               => 'Atas nama wajib diisi',
            'author.max'                    => 'Atas nama maksimal 255 karakter',
            'logo.string'                   => 'Format logo tidak valid',
            'order_view.required'           => 'Urutan tampilan wajib diisi',
            'order_view.integer'            => 'Urutan tampilan harus berupa angka',
            'order_view.min'                => 'Urutan tampilan minimal bernilai 1',
            'order_view.unique'             => 'Urutan tampilan ini sudah digunakan, silakan pilih nomor lain',
            'show_on_landing_page.required' => 'Status tampil landing page wajib diisi',
            'show_on_landing_page.in'       => 'Status tampil landing page tidak valid',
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