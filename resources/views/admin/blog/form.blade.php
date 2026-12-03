@extends('layouts.app')

@section('title', ($post->exists ? 'Modifier' : 'Nouvel').' article — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="blog" />

    <div class="serif" style="font-weight:700; font-size:26px; margin-bottom:28px;">{{ $post->exists ? 'Modifier « '.$post->title.' »' : 'Nouvel article' }}</div>

    <form method="POST" action="{{ $post->exists ? route('admin.blog.update', $post) : route('admin.blog.store') }}" enctype="multipart/form-data" id="blog-post-form" style="display:flex; flex-direction:column; gap:16px; max-width:720px;">
        @csrf
        @if ($post->exists) @method('PUT') @endif

        @error('title')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input name="title" value="{{ old('title', $post->title) }}" placeholder="Titre de l'article" class="field" required>

        <label style="font-size:12px; color:var(--gray-600);">
            Date et heure de mise en ligne
            @error('publish_at')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <input type="datetime-local" name="publish_at" class="field" value="{{ old('publish_at', optional($post->publish_at)->format('Y-m-d\TH:i')) }}" required>
            <div style="font-size:11px; color:var(--gray-500); margin-top:3px;">Tant que cette date n'est pas atteinte, l'article reste invisible sur le site.</div>
        </label>

        <label style="display:flex; align-items:center; gap:8px; font-size:13px; color:var(--gray-700);">
            <input type="checkbox" name="is_new_release" value="1" @checked(old('is_new_release', $post->is_new_release))>
            <span>Nouveautés — annoncer cet article par e-mail/SMS aux clients inscrits aux alertes Nouveautés</span>
        </label>
        <div style="font-size:11px; color:var(--gray-500); margin-top:-10px;">Envoyé au prochain passage du script quotidien « nouveautes », qui décoche automatiquement cette case une fois l'envoi fait.</div>

        <x-media-picker
            label="Image de l'article (facultative)"
            select-name="image_media_id"
            upload-name="image_upload"
            upload-folder-name="image_upload_folder_id"
            :current="$post->media"
            :folders="$mediaFolders"
            :default-folder-id="$mediaFolders->firstWhere('name', 'Général')?->id"
        />

        <div>
            <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:6px;">Contenu</label>
            @error('content')<div style="color:var(--red); font-size:13px; margin-bottom:6px;">{{ $message }}</div>@enderror
            <div id="editor" style="background:#fff; min-height:280px;">{!! old('content', $post->content) !!}</div>
            <textarea name="content" id="content-input" style="display:none;"></textarea>
        </div>

        <div style="display:flex; gap:14px; margin-top:12px;">
            <a href="{{ route('admin.blog.index') }}" class="btn btn-outline link">Annuler</a>
            <button type="submit" class="btn btn-primary">{{ $post->exists ? 'Enregistrer' : 'Publier' }}</button>
        </div>
    </form>

    @if ($post->exists)
        <div style="margin-top:32px; padding-top:24px; border-top:1px solid var(--line); max-width:720px;">
            <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-600); margin-bottom:14px;">Partager cet article sur vos réseaux</div>
            <div style="display:flex; gap:10px; flex-wrap:wrap;">
                <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blog.show', $post)) }}&quote={{ urlencode($post->title) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">Facebook</a>
                <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('blog.show', $post)) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">X</a>
                <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(route('blog.show', $post)) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">LinkedIn</a>
                <button type="button" id="instagram-share" class="btn btn-outline btn-small" data-share-url="{{ route('blog.show', $post) }}" data-share-title="{{ $post->title }}">Instagram</button>
            </div>
            <div id="instagram-share-note" style="display:none; font-size:12px; color:var(--green); margin-top:10px;">Lien copié ! Instagram ne permet pas le partage direct d'un lien : collez-le dans votre story ou votre bio.</div>
        </div>

        <form method="POST" action="{{ route('admin.blog.destroy', $post) }}" onsubmit="return confirm('Supprimer définitivement cet article, ainsi que ses commentaires et cœurs ?');" style="margin-top:24px;">
            @csrf @method('DELETE')
            <button type="submit" class="link" style="font-size:12px; color:var(--red); background:none; border:none; cursor:pointer; padding:0;">Supprimer cet article</button>
        </form>
    @endif
</div>

<link href="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.snow.css" rel="stylesheet">
<script src="https://cdn.jsdelivr.net/npm/quill@1.3.7/dist/quill.min.js"></script>
<script>
var quill = new Quill('#editor', {
    theme: 'snow',
    modules: {
        toolbar: [
            [{ header: [2, 3, false] }],
            ['bold', 'italic', 'underline'],
            ['link', 'blockquote'],
            [{ list: 'ordered' }, { list: 'bullet' }],
            ['clean'],
        ],
    },
});

document.getElementById('blog-post-form').addEventListener('submit', function (e) {
    document.getElementById('content-input').value = quill.root.innerHTML;

    if (quill.getText().trim().length === 0) {
        e.preventDefault();
        alert("Le contenu de l'article ne peut pas être vide.");
    }
});
</script>

<script>
(function () {
    var button = document.getElementById('instagram-share');
    if (! button) return;

    button.addEventListener('click', function () {
        var url = button.dataset.shareUrl;
        var title = button.dataset.shareTitle || '';
        var text = title ? title + ' — ' + url : url;
        var note = document.getElementById('instagram-share-note');

        function showNote() {
            note.style.display = '';
        }

        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(text).then(showNote).catch(function () {
                window.prompt('Copiez ce texte :', text);
            });
        } else {
            window.prompt('Copiez ce texte :', text);
        }
    });
})();
</script>
@endsection
