<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BlogPost;
use App\Models\MediaFolder;
use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BlogPostAdminController extends Controller
{
    public const PER_PAGE_OPTIONS = [10, 25, 100];

    public function index(Request $request)
    {
        $year = $request->filled('annee') ? (int) $request->get('annee') : null;
        $month = $request->filled('mois') ? (int) $request->get('mois') : null;

        $perPage = (int) $request->get('par_page', self::PER_PAGE_OPTIONS[0]);
        if (! in_array($perPage, self::PER_PAGE_OPTIONS, true)) {
            $perPage = self::PER_PAGE_OPTIONS[0];
        }

        $posts = BlogPost::withCount([
            'comments',
            'comments as pending_comments_count' => fn ($query) => $query->where('status', 'en_attente'),
        ])
            ->when($year, fn ($query) => $query->whereYear('publish_at', $year))
            ->when($month, fn ($query) => $query->whereMonth('publish_at', $month))
            ->orderByDesc('publish_at')
            ->paginate($perPage)
            ->withQueryString();

        return view('admin.blog.index', [
            'posts' => $posts,
            'perPage' => $perPage,
            'tree' => BlogPost::dateTree(BlogPost::query()),
            'year' => $year,
            'month' => $month,
            'totalCount' => BlogPost::count(),
        ]);
    }

    /**
     * Rendu public de l'article (même vue, mêmes likes/commentaires
     * approuvés) sans la restriction de BlogController::show() — sert à
     * l'admin pour visualiser un article pas encore en ligne ("À venir")
     * avant sa publication.
     */
    public function preview(BlogPost $blogPost)
    {
        $blogPost->load(['likes.user', 'approvedComments.user']);

        return view('blog.show', [
            'post' => $blogPost,
            'userHasLiked' => false,
        ]);
    }

    public function create()
    {
        return view('admin.blog.form', [
            'post' => new BlogPost,
            'mediaFolders' => MediaFolder::with('items')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate($this->rules());
        [$mediaId, $path] = $this->resolveMedia($request, null);

        BlogPost::create([
            'title' => $data['title'],
            'slug' => $this->uniqueSlug($data['title']),
            'content' => $data['content'],
            'publish_at' => $data['publish_at'],
            'image_media_id' => $mediaId,
            'image_path' => $path,
            'is_new_release' => $request->boolean('is_new_release'),
        ]);

        return redirect()->route('admin.blog.index')->with('status', 'Article créé.');
    }

    public function edit(BlogPost $blogPost)
    {
        return view('admin.blog.form', [
            'post' => $blogPost,
            'mediaFolders' => MediaFolder::with('items')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, BlogPost $blogPost)
    {
        $data = $request->validate($this->rules());
        [$mediaId, $path] = $this->resolveMedia($request, $blogPost);

        $blogPost->update([
            'title' => $data['title'],
            'content' => $data['content'],
            'publish_at' => $data['publish_at'],
            'image_media_id' => $mediaId,
            'image_path' => $path,
            'is_new_release' => $request->boolean('is_new_release'),
        ]);

        return redirect()->route('admin.blog.index')->with('status', 'Article mis à jour.');
    }

    public function destroy(BlogPost $blogPost)
    {
        $blogPost->delete();

        return redirect()->route('admin.blog.index')->with('status', 'Article supprimé.');
    }

    protected function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:255'],
            'content' => ['required', 'string'],
            'publish_at' => ['required', 'date'],
            'image_media_id' => ['nullable', 'exists:media_items,id'],
            'image_upload' => ['nullable', 'image', 'max:5120'],
            'image_upload_folder_id' => ['nullable', 'required_with:image_upload', 'exists:media_folders,id'],
        ];
    }

    /**
     * Same three-way resolution as books (see
     * BookAdminController::resolveMediaField): a new upload is added to
     * the library on the spot, an existing library image is picked from
     * the select, or the post keeps what it had — media id AND path, so a
     * post whose image predates the library isn't wiped out just because
     * it has no linked media item. Returns [mediaId, path].
     */
    protected function resolveMedia(Request $request, ?BlogPost $post): array
    {
        if ($request->hasFile('image_upload')) {
            $item = MediaItem::create([
                'media_folder_id' => $request->input('image_upload_folder_id'),
                'path' => $request->file('image_upload')->store('media', 'public'),
                'original_filename' => $request->file('image_upload')->getClientOriginalName(),
            ]);

            return [$item->id, $item->path];
        }

        if ($request->filled('image_media_id')) {
            $item = MediaItem::findOrFail((int) $request->input('image_media_id'));

            return [$item->id, $item->path];
        }

        return [$post?->image_media_id, $post?->image_path];
    }

    /**
     * Le slug ne change plus une fois l'article créé (voir update()) pour
     * ne pas casser un lien déjà partagé si le titre est corrigé après
     * publication.
     */
    protected function uniqueSlug(string $title): string
    {
        $base = Str::slug($title) ?: 'article';
        $slug = $base;
        $i = 2;

        while (BlogPost::where('slug', $slug)->exists()) {
            $slug = "{$base}-{$i}";
            $i++;
        }

        return $slug;
    }
}
