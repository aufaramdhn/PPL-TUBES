<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Comment;
use App\Models\User;
use App\Services\CommentService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller komentar artikel di panel admin yang didelegasikan ke CommentService.
 */
class CommentController extends Controller
{
    public function __construct(private readonly CommentService $commentService) {}

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->commentService->createFromRequest($request, $user);

        return back()->with('success', 'Komentar berhasil ditambahkan.');
    }

    public function update(Request $request, Comment $comment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        if (! $this->commentService->updateFromRequest($request, $user, $comment)) {
            return back()->with('error', 'Anda tidak berhak mengedit komentar ini.');
        }

        return back()->with('success', 'Komentar berhasil diperbarui.');
    }

    public function destroy(Request $request, Comment $comment): RedirectResponse
    {
        $user = $request->user();
        abort_unless($user instanceof User, 403);

        $this->commentService->deleteComment($user, $comment);

        return back()->with('success', 'Komentar berhasil dihapus.');
    }
}
