<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class SaveBookRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $presence = $this->isMethod('PATCH') ? ['sometimes', 'required'] : ['required'];

        return [
            'judul' => [...$presence, 'string', 'max:200'],
            'penulis' => [...$presence, 'string', 'max:150'],
            'penerbit' => [...$presence, 'string', 'max:150'],
            'tahun_terbit' => [...$presence, 'integer', 'min:1', 'max:9999'],
            'stok' => [...$presence, 'integer', 'min:0', 'max:1000000'],
            'cover' => ['nullable', 'file', 'image', 'mimes:jpg,jpeg,png', 'extensions:jpg,jpeg,png', 'max:2048'],
        ];
    }
}
