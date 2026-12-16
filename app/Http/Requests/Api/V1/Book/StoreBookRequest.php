<?php

namespace App\Http\Requests\Api\V1\Book;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class StoreBookRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $currentYear = now()->year;

        return [
            'title' => ['required', 'string', 'min:1', 'max:200'],
            'author' => ['required', 'string', 'min:1', 'max:100'],
            'isbn' => ['required', 'string', 'digits:13', 'unique:books,isbn'],
            'published_year' => ['nullable', 'integer', 'min:1900', "max:{$currentYear}"],
            'stock' => ['required', 'integer', 'min:0'],
        ];
    }
}
