<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

/**
 * Kelas dasar FormRequest artikel untuk menyatukan aturan validasi dan pesan error bersama.
 */
abstract class ArticleFormRequest extends FormRequest
{
    /**
     * Aturan validasi dasar yang berlaku saat pembuatan maupun pembaruan artikel.
     *
     * @return array<string, array<int, string>|string>
     */
    protected function baseArticleRules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'category_id' => ['required', 'exists:categories,id'],
            'tags' => ['nullable', 'array'],
            'tags.*' => ['exists:tags,id'],
            'blocks' => ['required', 'array'],
            'blocks.*.type' => ['required', 'string'],
            'blocks.*.content' => ['nullable', 'string'],
        ];
    }

    /**
     * Pesan kesalahan validasi kustom dalam bahasa Indonesia.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'title.required' => 'Judul artikel wajib diisi.',
            'blocks.required' => 'Artikel harus memiliki konten.',
        ];
    }
}
