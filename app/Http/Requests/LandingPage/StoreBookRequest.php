<?php

namespace App\Http\Requests\LandingPage;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class StoreBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'package' => 'required|string|max:255',
            'type_payment' => 'required|string|max:255',
            'tenor' => 'nullable|required_if:type_payment,INSTALLMENT|in:1,3,6,12',
            'name_student' => 'required|string|max:255',
            'parent_student' => 'required|string|max:255',
            'whatsapp_student' => ['required', 'string', 'min:10', 'max:16', 'regex:/^(?:\+62|62|0)8[1-9][0-9]{7,12}$/'],
            'email_student' => 'nullable|email|max:255',
        ];
    }

    public function messages(): array
    {
        return [
            'package.required' => 'Paket wajib dipilih',
            'type_payment.required' => 'Tipe pembayaran wajib diisi',
            'tenor.required_if' => 'Tenor wajib dipilih jika menggunakan cicilan',
            'tenor.in' => 'Tenor tidak valid',
            'name_student.required' => 'Nama siswa wajib diisi',
            'parent_student.required' => 'Nama orang tua wajib diisi',
            'whatsapp_student.required' => 'Nomor WhatsApp wajib diisi',
            'whatsapp_student.min' => 'Nomor WhatsApp minimal 10 karakter',
            'whatsapp_student.max' => 'Nomor WhatsApp maksimal 16 karakter',
            'whatsapp_student.regex' => 'Format nomor WhatsApp tidak valid (harus diawali 08, 628, atau +628)',
            'email_student.email' => 'Format email tidak valid',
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