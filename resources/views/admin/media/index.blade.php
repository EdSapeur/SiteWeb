@extends('layouts.app')

@section('title', 'Médiathèque — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="mediatheque" />

    <div style="display:grid; grid-template-columns:1fr 340px; gap:56px; align-items:start; margin-top:32px;" class="grid-2">
        <div>
            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-bottom:28px;">
                <a href="{{ route('admin.mediatheque.index') }}" class="chip @if(! $selectedFolderId) active @endif" style="border:none;">Tous ({{ $folders->sum('items_count') }})</a>
                @foreach ($folders as $folder)
                    <a href="{{ route('admin.mediatheque.index', ['dossier' => $folder->id]) }}" class="chip @if($selectedFolderId === $folder->id) active @endif" style="border:none;">{{ $folder->name }} ({{ $folder->items_count }})</a>
                @endforeach
            </div>

            @if ($items->isEmpty())
                <p style="color:var(--gray-600); font-size:14px;">Aucune image dans ce dossier.</p>
            @endif

            <div class="book-grid cols-5">
                @foreach ($items as $item)
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div class="cover" style="width:100%; aspect-ratio:4/3;">
                            <img src="{{ $item->url() }}" alt="{{ $item->original_filename }}" style="object-fit:cover;">
                        </div>
                        <form method="POST" action="{{ route('admin.mediatheque.update', $item) }}" style="display:flex; gap:4px; align-items:center;">
                            @csrf @method('PUT')
                            <input name="original_filename" value="{{ $item->original_filename }}" class="field" style="font-size:12px; padding:6px 8px;" required>
                            <button type="submit" class="link" style="font-size:11px; color:var(--orange); background:none; border:none; padding:0; cursor:pointer; flex:none;" title="Renommer">✓</button>
                        </form>
                        <div style="font-size:11px; color:var(--gray-500);">{{ $item->folder->name }}</div>
                        @if ($item->inUse)
                            <div style="font-size:11px; color:var(--gray-500);">Utilisée — non supprimable</div>
                        @else
                            <form method="POST" action="{{ route('admin.mediatheque.destroy', $item) }}" onsubmit="return confirm('Supprimer définitivement cette image ?');">
                                @csrf @method('DELETE')
                                <button type="submit" class="link" style="font-size:11px; color:var(--red); background:none; border:none; padding:0; cursor:pointer;">Supprimer</button>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div style="display:flex; flex-direction:column; gap:28px;">
            <div class="card-box">
                <div class="serif" style="font-weight:700; font-size:17px; margin-bottom:6px;">Ajouter une image</div>
                <form method="POST" action="{{ route('admin.mediatheque.store') }}" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    @error('file')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    <input type="file" name="file" accept="image/*" class="field" required>
                    @error('media_folder_id')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    <select name="media_folder_id" class="field" required>
                        <option value="" disabled selected>Choisir un dossier</option>
                        @foreach ($folders as $folder)
                            <option value="{{ $folder->id }}" @selected($selectedFolderId === $folder->id)>{{ $folder->name }}</option>
                        @endforeach
                    </select>
                    <button type="submit" class="btn btn-primary btn-small">Importer</button>
                </form>
            </div>

            <div class="card-box">
                <div class="serif" style="font-weight:700; font-size:17px; margin-bottom:6px;">Nouveau dossier</div>
                <form method="POST" action="{{ route('admin.mediatheque.dossiers.store') }}" style="display:flex; flex-direction:column; gap:12px;">
                    @csrf
                    @error('name')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                    <input name="name" placeholder="Nom du dossier" class="field" required>
                    <button type="submit" class="btn btn-outline btn-small">Créer</button>
                </form>
            </div>

            @if ($folders->isNotEmpty())
                <div class="card-box">
                    <div class="serif" style="font-weight:700; font-size:17px; margin-bottom:10px;">Dossiers</div>
                    <div style="display:flex; flex-direction:column; gap:10px;">
                        @foreach ($folders as $folder)
                            <div style="display:flex; align-items:center; justify-content:space-between; gap:12px; font-size:13px;">
                                <span>{{ $folder->name }} <span style="color:var(--gray-500);">({{ $folder->items_count }})</span></span>
                                @if ($folder->items_count === 0)
                                    <form method="POST" action="{{ route('admin.mediatheque.dossiers.destroy', $folder) }}" onsubmit="return confirm('Supprimer ce dossier vide ?');">
                                        @csrf @method('DELETE')
                                        <button type="submit" class="link" style="font-size:11px; color:var(--red); background:none; border:none; padding:0; cursor:pointer;">Supprimer</button>
                                    </form>
                                @endif
                            </div>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
@endsection
