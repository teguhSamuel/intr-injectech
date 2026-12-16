<?php

namespace App\Http\Requests\App\HeroSection;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class UpdateHeroSectionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'main_headline'         => 'required|string|max:255',
            'sub_headline'          => 'required|string|max:255',
            'tagline'               => 'required|string|max:255',
            'value_propositio_1'    => 'required|string|max:255',
            'value_propositio_2'    => 'required|string|max:255',
            'value_propositio_3'    => 'required|string|max:255',
            'value_propositio_4'    => 'required|string|max:255',
            'banner_state'          => 'required|string|in:KEEP,NEW',
            'banner'                => 'required_if:banner_state,NEW|nullable|string',
        ];
    }

    public function messages(): array
    {
        return [
            'main_headline.required'                    => 'Headline Utama wajib diisi.',
            'main_headline.max'                         => 'Headline Utama maksimal 255 karakter.',
            'sub_headline.required'                     => 'Sub-Headline wajib diisi.',
            'sub_headline.max'                          => 'Sub-Headline maksimal 255 karakter.',
            'tagline.required'                          => 'Tagline wajib diisi.',
            'tagline.max'                               => 'Tagline maksimal 255 karakter.',
            'value_propositio_1.required'               => 'Value proposition pertama wajib diisi.',
            'value_propositio_1.max'                    => 'Value proposition pertama maksimal 255 karakter.',
            'value_propositio_2.required'               => 'Value proposition ke dua wajib diisi.',
            'value_propositio_2.max'                    => 'Value proposition ke dua maksimal 255 karakter.',
            'value_propositio_3.required'               => 'Value proposition ke tiga wajib diisi.',
            'value_propositio_3.max'                    => 'Value proposition ke tiga maksimal 255 karakter.',
            'value_propositio_4.required'               => 'Value proposition ke empat wajib diisi.',
            'value_propositio_4.max'                    => 'Value proposition ke empat maksimal 255 karakter.',
            'banner_state.required'                     => 'Banner tidak valid.',
            'banner_state.in'                           => 'Banner tidak valid.',
            'banner.required_if'                        => 'Silahkan upload logo banner terlebih dahulu.',
            'banner.string'                             => 'Format banner tidak valid.',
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