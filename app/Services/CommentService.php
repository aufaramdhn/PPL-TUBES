<?php

namespace App\Services;

use App\Models\Comment;
use App\Models\User;
use Illuminate\Http\Request;

/**
 * Layanan bersama untuk validasi, pembuatan, pembaruan, dan penghapusan komentar.
 */
class CommentService
{
    /**
     * Validasi dan simpan komentar baru untuk pengguna terautentikasi.
     */
    public function createFromRequest(Request $request, User $user): Comment
    {
        $validated = $request->validate(
            [
                'content' => ['required', 'string', 'max:1000'],
                'article_id' => ['required', 'exists:articles,id'],
            ],
            [
                'content.required' => 'Komentar tidak boleh kosong.',
                'content.max' => 'Komentar maksimal 1000 karakter.',
            ]
        );

        return Comment::create([
            'article_id' => (int) $validated['article_id'],
            'user_id' => $user->id,
            'content' => (string) $validated['content'],
            'status' => 'approved',
        ]);
    }

    /**
     * Perbarui isi komentar apabila pengguna adalah pemilik komentar tersebut.
     */
    public function updateFromRequest(Request $request, User $user, Comment $comment): bool
    {
        if (! $user->is($comment->user)) {
            return false;
        }

        $validated = $request->validate([
            'content' => ['required', 'string', 'max:1000'],
        ]);

        $comment->update([
            'content' => (string) $validated['content'],
        ]);

        return true;
    }

    /**
     * Hapus komentar apabila pengguna adalah pemilik atau admin.
     */
    public function deleteComment(User $user, Comment $comment): void
    {
        if ((int) $user->id !== (int) $comment->user_id && ! $user->isAdmin()) {
            abort(403, 'Unauthorized action.');
        }

        $comment->delete();
    }
}
