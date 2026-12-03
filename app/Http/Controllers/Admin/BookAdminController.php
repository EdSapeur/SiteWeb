<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Book;
use App\Models\MediaFolder;
use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class BookAdminController extends Controller
{
    public function index()
    {
        return view('admin.books.index', [
            'books' => Book::orderBy('position')->get(),
        ]);
    }

    public function create()
    {
        return view('admin.books.form', [
            'book' => new Book,
            'nextPosition' => Book::max('position') + 1,
            'mediaFolders' => MediaFolder::with('items')->orderBy('name')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $data['slug'] = Str::slug($data['title']);
        $data = $this->handleUploads($request, $data);

        Book::create($data);

        return redirect()->route('admin.books.index')->with('status', 'Roman ajouté.');
    }

    public function edit(Book $book)
    {
        return view('admin.books.form', [
            'book' => $book,
            'nextPosition' => $book->position,
            'mediaFolders' => MediaFolder::with('items')->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Book $book)
    {
        $data = $this->validated($request, $book->id);
        $data['slug'] = Str::slug($data['title']);
        $data = $this->handleUploads($request, $data, $book);

        $book->update($data);

        return redirect()->route('admin.books.index')->with('status', 'Roman mis à jour.');
    }

    public function destroy(Book $book)
    {
        $book->delete();

        return redirect()->route('admin.books.index')->with('status', 'Roman supprimé.');
    }

    protected function validated(Request $request, ?int $bookId = null): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'author' => ['nullable', 'string', 'max:255'],
            'pages' => ['nullable', 'integer', 'min:1'],
            'weight_grams' => ['nullable', 'integer', 'min:1'],
            'price' => ['nullable', 'numeric', 'min:0'],
            'isbn' => ['nullable', 'string', 'max:32'],
            'synopsis' => ['nullable', 'string'],
            'status' => ['required', 'in:disponible,a_paraitre,epuise,en_ecriture,precommande'],
            'release_date' => ['nullable', 'date'],
            'is_new' => ['sometimes', 'boolean'],
            'stock' => ['required', 'integer', 'min:0'],
            'low_stock_threshold' => ['required', 'integer', 'min:0'],
            'position' => ['required', 'integer', 'min:1'],
            'cover_media_id' => ['nullable', 'exists:media_items,id'],
            'cover_upload' => ['nullable', 'image', 'max:5120'],
            'cover_upload_folder_id' => ['nullable', 'required_with:cover_upload', 'exists:media_folders,id'],
            'back_cover_media_id' => ['nullable', 'exists:media_items,id'],
            'back_cover_upload' => ['nullable', 'image', 'max:5120'],
            'back_cover_upload_folder_id' => ['nullable', 'required_with:back_cover_upload', 'exists:media_folders,id'],
        ]);
    }

    protected function handleUploads(Request $request, array $data, ?Book $book = null): array
    {
        $data['is_new'] = $request->boolean('is_new');

        $data = $this->resolveMediaField($request, $data, 'cover', $book);
        $data = $this->resolveMediaField($request, $data, 'back_cover', $book);

        return $data;
    }

    /**
     * A cover/back_cover picks a library image three ways: a brand new
     * upload (added to the library on the spot), an existing library
     * image chosen from the select, or — if neither was touched — the
     * book keeps whatever it already had (media id AND path, so a book
     * whose cover predates the library isn't wiped out just because it
     * has no linked media item). "*_path" is kept in sync from the
     * resolved media item so every view can keep rendering it as before,
     * unaware the library exists.
     */
    protected function resolveMediaField(Request $request, array $data, string $field, ?Book $book): array
    {
        $uploadField = $field.'_upload';
        $mediaIdField = $field.'_media_id';
        $pathField = $field.'_path';

        unset($data[$uploadField], $data[$field.'_upload_folder_id']);

        if ($request->hasFile($uploadField)) {
            $item = MediaItem::create([
                'media_folder_id' => $request->input($field.'_upload_folder_id'),
                'path' => $request->file($uploadField)->store('media', 'public'),
                'original_filename' => $request->file($uploadField)->getClientOriginalName(),
            ]);
            $data[$mediaIdField] = $item->id;
            $data[$pathField] = $item->path;
        } elseif ($request->filled($mediaIdField)) {
            $item = MediaItem::findOrFail((int) $request->input($mediaIdField));
            $data[$mediaIdField] = $item->id;
            $data[$pathField] = $item->path;
        } else {
            $data[$mediaIdField] = $book?->{$mediaIdField};
            $data[$pathField] = $book?->{$pathField};
        }

        return $data;
    }
}
