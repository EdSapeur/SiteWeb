<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogComment;

class BlogCommentAdminController extends Controller
{
    public function index()
    {
        // Les commentaires en attente remontent en premier (à traiter en
        // priorité), quelle que soit leur date — CASE WHEN plutôt que
        // FIELD() pour rester compatible SQLite (tests) et MySQL/MariaDB
        // (production).
        $comments = BlogComment::with(['post', 'user'])
            ->orderByRaw("CASE status WHEN 'en_attente' THEN 0 WHEN 'publie' THEN 1 ELSE 2 END")
            ->latest()
            ->get();

        return view('admin.blog.comments', ['comments' => $comments]);
    }

    public function approve(BlogComment $blogComment)
    {
        $blogComment->update(['status' => 'publie']);

        return redirect()->route('admin.blog.comments')->with('status', 'Commentaire publié.');
    }

    public function hide(BlogComment $blogComment)
    {
        $blogComment->update(['status' => 'masque']);

        return redirect()->route('admin.blog.comments')->with('status', 'Commentaire masqué.');
    }

    public function destroy(BlogComment $blogComment)
    {
        $blogComment->delete();

        return redirect()->route('admin.blog.comments')->with('status', 'Commentaire supprimé.');
    }
}
