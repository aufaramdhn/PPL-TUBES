<?php

namespace App\Http\Requests;

use App\Models\Article;

/**
 * Validasi dan otorisasi permintaan pembaruan artikel.
 */
class UpdateArticleRequest extends ArticleFormRequest
{
    /**
     * Izinkan admin di rute admin atau penulis pemilik artikel di rute profil.
     */
    public function authorize(): bool
    {
        $user = $this->user();

        if ($user === null) {
            return false;
        }

        if ($this->routeIs('admin.*')) {
            return $user->isAdmin();
        }

        $article = $this->route('article');

        return $article instanceof Article
            && $user->canManageArticles()
            && (int) $article->user_id === (int) $user->id;
    }

    /**
     * Aturan validasi pembaruan artikel.
     *
     * @return array<string, array<int, string>|string>
     */
    public function rules(): array
    {
        return array_merge($this->baseArticleRules(), [
            'status' => ['required', 'in:published,archived,draft'],
            'thumbnail' => ['nullable', 'image', 'max:2048'],
            'blocks.*.image' => ['nullable', 'image', 'max:2048'],
            'blocks.*.existing_media_path' => ['nullable', 'string'],
        ]);
    }
}
