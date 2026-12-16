<?php

namespace App\Http\Requests\App\Gallery;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateGalleryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $galleryId = $this->route('id');

        return [
            'title'             => 'required|string|max:100',
            'category'          => 'required|string|max:255',
            'foto_state'        => 'required|string|in:KEEP,NEW',
            'foto'              => 'required_if:foto_state,NEW|nullable|string',
            'order_view'        => [
                'required',
                'integer',
                Rule::unique('tbl_gallery', 'order_view')->ignore($galleryId),
            ],
            'is_publish'        => 'required|in:0,1',
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                => 'Judul foto wajib diisi',
            'title.max'                     => 'Judul foto maksimal 255 karakter',
            'category.required'             => 'Kategori wajib diisi',
            'category.max'                  => 'Kategori maksimal 255 karakter',
            'foto_state.required'           => 'Foto tidak valid.',
            'foto_state.in'                 => 'Foto tidak valid.',
            'foto.required_if'              => 'Silahkan upload foto terlebih dahulu.',
            'foto.string'                   => 'Foto tidak valid.',
            'order_view.required'           => 'Urutan tampilan wajib diisi',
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