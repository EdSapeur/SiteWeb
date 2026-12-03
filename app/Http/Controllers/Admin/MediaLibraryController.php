<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\MediaFolder;
use App\Models\MediaItem;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaLibraryController extends Controller
{
    public function index(Request $request)
    {
        $folders = MediaFolder::withCount('items')->orderBy('name')->get();

        $selectedFolderId = $request->integer('dossier') ?: null;

        $items = MediaItem::with('folder')
            ->when($selectedFolderId, fn ($q) => $q->where('media_folder_id', $selectedFolderId))
            ->latest()
            ->get()
            ->each(fn (MediaItem $item) => $item->inUse = $item->isInUse());

        return view('admin.media.index', [
            'folders' => $folders,
            'items' => $items,
            'selectedFolderId' => $selectedFolderId,
        ]);
    }

    public function storeFolder(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:media_folders,name'],
        ]);

        MediaFolder::create($data);

        return redirect()->route('admin.mediatheque.index')->with('status', 'Dossier créé.');
    }

    public function destroyFolder(MediaFolder $folder)
    {
        if ($folder->items()->exists()) {
            return redirect()->route('admin.mediatheque.index')->with('error', 'Ce dossier contient encore des images : videz-le avant de le supprimer.');
        }

        $folder->delete();

        return redirect()->route('admin.mediatheque.index')->with('status', 'Dossier supprimé.');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'media_folder_id' => ['required', 'exists:media_folders,id'],
            'file' => ['required', 'image', 'max:5120'],
        ]);

        $file = $request->file('file');

        MediaItem::create([
            'media_folder_id' => $data['media_folder_id'],
            'path' => $file->store('media', 'public'),
            'original_filename' => $file->getClientOriginalName(),
        ]);

        return redirect()->route('admin.mediatheque.index', ['dossier' => $data['media_folder_id']])->with('status', 'Image ajoutée à la bibliothèque.');
    }

    public function update(Request $request, MediaItem $item)
    {
        $data = $request->validate([
            'original_filename' => ['required', 'string', 'max:255'],
        ]);

        $item->update($data);

        return redirect()->route('admin.mediatheque.index', ['dossier' => $item->media_folder_id])->with('status', 'Image renommée.');
    }

    public function destroy(MediaItem $item)
    {
        if ($item->isInUse()) {
            return redirect()->route('admin.mediatheque.index')->with('error', 'Cette image est utilisée par un roman ou un article : elle ne peut pas être supprimée.');
        }

        Storage::disk('public')->delete($item->path);
        $item->delete();

        return redirect()->route('admin.mediatheque.index')->with('status', 'Image supprimée.');
    }
}
