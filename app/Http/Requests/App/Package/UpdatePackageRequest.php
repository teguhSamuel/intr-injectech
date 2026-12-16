<?php

namespace App\Http\Requests\App\Package;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdatePackageRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation()
    {
        
        $this->merge([
            'registration_fee'     => $this->registration_fee ? str_replace('.', '', $this->registration_fee) : null,
            'admission_fee'        => $this->admission_fee ? str_replace('.', '', $this->admission_fee) : null,
            'monthly_tuition'      => $this->monthly_tuition ? str_replace('.', '', $this->monthly_tuition) : null,
            'uniform_and_book_fee' => $this->uniform_and_book_fee ? str_replace('.', '', $this->uniform_and_book_fee) : null,
            'cash_discount'        => $this->cash_discount ? str_replace('.', '', $this->cash_discount) : null,
        ]);
    }

    public function rules(): array
    {
        return [
            'name'                 => 'required|string|max:255',
            'registration_fee'     => 'nullable|numeric|min:0',
            'admission_fee'        => 'required|numeric|min:0',
            'monthly_tuition'      => 'required|numeric|min:0',
            'uniform_and_book_fee' => 'nullable|numeric|min:0',
            'cash_discount'        => 'nullable|numeric|min:0',
            'facility_description' => 'nullable|string',
            'is_active'            => 'required|in:0,1',
            'is_populer'           => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'name.required'                 => 'Nama paket wajib diisi',
            'name.max'                      => 'Nama paket maksimal 255 karakter',
            'admission_fee.required'        => 'Uang pangkal wajib diisi',
            'admission_fee.numeric'         => 'Uang pangkal harus berupa angka',
            'monthly_tuition.required'      => 'SPP bulanan wajib diisi',
            'monthly_tuition.numeric'       => 'SPP bulanan harus berupa angka',
            'registration_fee.numeric'      => 'Biaya pendaftaran harus berupa angka',
            'uniform_and_book_fee.numeric'  => 'Biaya seragam & buku harus berupa angka',
            'cash_discount.numeric'         => 'Diskon cash harus berupa angka',
            'is_active.required'            => 'Status aktif wajib diisi',
            'is_populer.required'           => 'Status populer wajib diisi',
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