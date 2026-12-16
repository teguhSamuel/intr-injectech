<?php

namespace App\Http\Requests\App\Announcement;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;
use Illuminate\Validation\Rule;

class UpdateAnnouncementRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        $announcementId = $this->route('id');

        return [
            'title'             => 'required|string|max:100',
            'thumbnail'         => 'required_if:foto_state,NEW|nullable|string',
            'thumbnail_state'   => 'required|string|in:KEEP,NEW',
            'date_publish'      => 'required|date',
            'content'           => 'required|string',
            'is_publish'        => 'required|in:0,1',
            'sluq'        => [
                'required',
                'string',
                'string',
                'alpha_dash',
                Rule::unique('tbl_announcement', 'sluq')->ignore($announcementId),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required'                    => 'Judul wajib diisi',
            'title.max'                         => 'Judul maksimal 100 karakter',
            'sluq.required'                     => 'Slug wajib diisi',
            'sluq.unique'                       => 'Slug sudah digunakan, silakan gunakan yang lain',
            'sluq.alpha_dash'                   => 'Slug tidak boleh mengandung spasi atau karakter khusus (hanya boleh huruf, angka, - dan _)',
            'thumbnail.required'                => 'Thumbnail tidak boleh kosong',
            'thumbnail.string'                  => 'Format thumbnail tidak valid',
            'date_publish.required'             => 'Tanggal publish wajib diisi',
            'date_publish.date'                 => 'Format tanggal publish tidak valid',
            'content.required'                  => 'Konten wajib diisi',
            'is_publish.required'               => 'Status publish wajib diisi',
            'is_publish.in'                     => 'Status publish tidak valid',
            'thumbnail_state.required'          => 'Thumbnail tidak valid.',
            'thumbnail_state.in'                => 'Thumbnail tidak valid.',
            'thumbnail.required_if'             => 'Silahkan upload Thumbnail terlebih dahulu.',
            'thumbnail.string'                  => 'Thumbnail tidak valid.',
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