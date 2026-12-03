@extends('layouts.app')

@section('title', ($book->exists ? 'Modifier' : 'Ajouter').' un roman — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="books" />

    <div class="serif" style="font-weight:700; font-size:26px; margin-bottom:28px;">{{ $book->exists ? 'Modifier « '.$book->title.' »' : 'Ajouter un roman' }}</div>

    <form method="POST" action="{{ $book->exists ? route('admin.books.update', $book) : route('admin.books.store') }}" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:16px; max-width:640px;">
        @csrf
        @if ($book->exists) @method('PUT') @endif

        <input name="title" value="{{ old('title', $book->title) }}" placeholder="Titre" class="field" required>

        <input name="author" value="{{ old('author', $book->author) }}" placeholder="Auteur" class="field">

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px;">
            <input name="pages" type="number" min="1" value="{{ old('pages', $book->pages) }}" placeholder="Nombre de pages" class="field">
            <input name="price" type="number" step="0.5" min="0" value="{{ old('price', $book->price) }}" placeholder="Prix (€)" class="field">
            <label style="font-size:12px; color:var(--gray-600);">Poids (g) — usage interne
                <input name="weight_grams" type="number" min="1" value="{{ old('weight_grams', $book->weight_grams) }}" placeholder="Ex. 320" class="field">
                <div style="font-size:11px; color:var(--gray-500); margin-top:3px;">Jamais affiché sur le site — sert au calcul des frais Mondial Relay.</div>
            </label>
        </div>

        <input name="isbn" value="{{ old('isbn', $book->isbn) }}" placeholder="ISBN (facultatif)" class="field">

        <textarea name="synopsis" rows="6" placeholder="Résumé" class="field">{{ old('synopsis', $book->synopsis) }}</textarea>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
            <select name="status" class="field">
                <option value="disponible" @selected(old('status', $book->status ?: 'disponible') === 'disponible')>Disponible</option>
                <option value="a_paraitre" @selected(old('status', $book->status) === 'a_paraitre')>À paraître (Prochainement)</option>
                <option value="epuise" @selected(old('status', $book->status) === 'epuise')>Épuisé</option>
                <option value="precommande" @selected(old('status', $book->status) === 'precommande')>Précommande</option>
                <option value="en_ecriture" @selected(old('status', $book->status) === 'en_ecriture')>En écriture (masqué du site)</option>
            </select>
            <label style="display:flex; align-items:center; gap:10px; font-size:14px;">
                <input type="checkbox" name="is_new" value="1" @checked(old('is_new', $book->is_new))>
                <span>Bandeau « Nouveauté »</span>
            </label>
        </div>

        <label style="font-size:12px; color:var(--gray-600);">Date de sortie prévisionnelle
            <input name="release_date" type="date" value="{{ old('release_date', $book->release_date?->format('Y-m-d')) }}" class="field">
            <div style="font-size:11px; color:var(--gray-500); margin-top:3px;">Affichée dans « Les prochaines sorties » sur la page d'accueil, si ce roman est À paraître, en Précommande, ou marqué Nouveauté.</div>
        </label>

        <div style="display:grid; grid-template-columns:1fr 1fr 1fr; gap:14px;">
            <label style="font-size:12px; color:var(--gray-600);">Stock
                <input name="stock" type="number" min="0" value="{{ old('stock', $book->exists ? $book->stock : 0) }}" class="field" required>
            </label>
            <label style="font-size:12px; color:var(--gray-600);">Seuil d'alerte
                <input name="low_stock_threshold" type="number" min="0" value="{{ old('low_stock_threshold', $book->exists ? $book->low_stock_threshold : 20) }}" class="field" required>
            </label>
            <label style="font-size:12px; color:var(--gray-600);">Position dans le catalogue
                <input name="position" type="number" min="1" value="{{ old('position', $nextPosition) }}" class="field" required>
            </label>
        </div>

        <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
            <x-media-picker
                label="Couverture (1ère de couverture)"
                select-name="cover_media_id"
                upload-name="cover_upload"
                upload-folder-name="cover_upload_folder_id"
                :current="$book->coverMedia"
                :folders="$mediaFolders"
                :default-folder-id="$mediaFolders->firstWhere('name', 'Roman')?->id"
            />
            <x-media-picker
                label="4ème de couverture"
                select-name="back_cover_media_id"
                upload-name="back_cover_upload"
                upload-folder-name="back_cover_upload_folder_id"
                :current="$book->backCoverMedia"
                :folders="$mediaFolders"
                :default-folder-id="$mediaFolders->firstWhere('name', 'Roman')?->id"
            />
        </div>

        <div style="display:flex; gap:14px; margin-top:12px;">
            <a href="{{ route('admin.books.index') }}" class="btn btn-outline link">Annuler</a>
            <button type="submit" class="btn btn-primary">Enregistrer</button>
        </div>
    </form>

    @if ($book->exists)
        <form method="POST" action="{{ route('admin.books.destroy', $book) }}" onsubmit="return confirm('Supprimer définitivement ce roman ?');" style="margin-top:24px;">
            @csrf @method('DELETE')
            <button type="submit" class="link" style="font-size:12px; color:var(--red); background:none; border:none; cursor:pointer; padding:0;">Supprimer ce roman</button>
        </form>
    @endif
</div>
@endsection
