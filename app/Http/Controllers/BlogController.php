<?php

namespace App\Http\Controllers;

use App\Models\BlogPost;
use Illuminate\Http\Request;

class BlogController extends Controller
{
    public const PER_PAGE_OPTIONS = [5, 10, 20];

    public function index(Request $request)
    {
        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);

        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $year = $request->filled('annee') ? (int) $request->get('annee') : null;
        $month = $request->filled('mois') ? (int) $request->get('mois') : null;

        $posts = BlogPost::published()
            ->withCount('likes')
            ->when($year, fn ($query) => $query->whereYear('publish_at', $year))
            ->when($month, fn ($query) => $query->whereMonth('publish_at', $month))
            ->orderByDesc('publish_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('blog.index', [
            'posts' => $posts,
            'perPage' => $perPage,
            'tree' => BlogPost::dateTree(BlogPost::published()),
            'year' => $year,
            'month' => $month,
            'totalCount' => BlogPost::published()->count(),
        ]);
    }

    public function show(BlogPost $blogPost)
    {
        abort_unless($blogPost->isPublished(), 404);

        $blogPost->load(['likes.user', 'approvedComments.user']);

        $userHasLiked = auth()->check()
            && $blogPost->likes->contains('user_id', auth()->id());

        return view('blog.show', [
            'post' => $blogPost,
            'userHasLiked' => $userHasLiked,
        ]);
    }

    public function toggleLike(Request $request, BlogPost $blogPost)
    {
        abort_unless($blogPost->isPublished(), 404);

        $like = $blogPost->likes()->where('user_id', $request->user()->id)->first();

        if ($like) {
            $like->delete();
        } else {
            $blogPost->likes()->create(['user_id' => $request->user()->id]);
        }

        return redirect()->route('blog.show', $blogPost);
    }

    public function storeComment(Request $request, BlogPost $blogPost)
    {
        abort_unless($blogPost->isPublished(), 404);

        $data = $request->validate([
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $blogPost->comments()->create([
            'user_id' => $request->user()->id,
            'body' => $data['body'],
            'status' => 'en_attente',
        ]);

        return redirect()->route('blog.show', $blogPost)
            ->with('status', 'Merci, votre commentaire a été envoyé et sera visible après validation.');
    }
}
