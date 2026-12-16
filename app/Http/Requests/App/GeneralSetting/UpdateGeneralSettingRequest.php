<?php

namespace App\Http\Requests\App\GeneralSetting;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateGeneralSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'school'              => 'required|string|max:255',
            'address'             => 'nullable|string',
            'phone'               => 'nullable|string|max:50',
            'whatsapp'            => ['required', 'string', 'regex:/^628[0-9]{8,11}$/'],
            'email'               => 'nullable|email|max:255',
            
            // Validasi state & file untuk ic_header (Wajib)
            'ic_header_state'     => 'required|string|in:KEEP,NEW',
            'ic_header'           => 'required_if:ic_header_state,NEW|nullable|string',

            // Validasi state & file untuk ic_favicon (Wajib)
            'ic_favicon_state'    => 'required|string|in:KEEP,NEW',
            'ic_favicon'          => 'required_if:ic_favicon_state,NEW|nullable|string',

            'instagram'           => 'nullable|string|max:255',
            'youtube'             => 'nullable|string|max:255',
            'facebook'            => 'nullable|string|max:255',
            'google_map_embed'    => 'nullable|string',
            'meta_title'          => 'nullable|string|max:255',
            'meta_description'    => 'nullable|string',
            'google_analytics_id' => 'nullable|string|max:100',
            'meta_pixel'          => 'nullable|string|max:100',
        ];
    }

    public function messages(): array
    {
        return [
            'school.required'          => 'Nama sekolah wajib diisi.',
            'school.max'               => 'Nama sekolah maksimal 255 karakter.',
            'whatsapp.required'        => 'Nomor WhatsApp wajib diisi.',
            'whatsapp.regex'           => 'Format nomor WhatsApp harus menggunakan awalan 628 (Contoh: 6281234567890).',
            
            'ic_header_state.required'  => 'Logo header tidak valid.',
            'ic_header_state.in'        => 'Logo header tidak valid.',
            'ic_header.required_if'     => 'Silahkan upload logo header terlebih dahulu.',
            'ic_header.string'          => 'Format logo header tidak valid.',

            'ic_favicon_state.required' => 'Logo favicon tidak valid.',
            'ic_favicon_state.in'       => 'Logo favicon tidak valid.',
            'ic_favicon.required_if'    => 'Silahkan upload favicon terlebih dahulu.',
            'ic_favicon.string'         => 'Format favicon tidak valid.',

            'email.email'               => 'Format email tidak valid.',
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