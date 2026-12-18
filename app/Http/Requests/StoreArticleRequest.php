<?php

namespace App\Http\Requests;

/**
 * Validasi dan otorisasi permintaan pembuatan artikel baru.
 */
class StoreArticleRequest extends ArticleFormRequest
{
    /**
     * Pastikan hanya editor atau admin yang dapat membuat artikel.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        return $user !== null && $user->canManageArticles();
    }

    /**
     * Aturan validasi pembuatan artikel.
     *
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return array_merge($this->baseArticleRules(), [
            'thumbnail' => ['nullable', 'image'],
            'blocks.*.image' => ['nullable', 'image'],
        ]);
    }
}
