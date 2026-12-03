@extends('layouts.app')

@section('title', $post->title.' — Blog — Les Éditions du Sapeur')

{{--
    Facebook et LinkedIn ignorent tout texte passé en paramètre d'URL au
    moment du partage : ils vont eux-mêmes chercher ces balises sur la
    page cible pour composer leur aperçu (titre, description, image).
    C'est donc ici, et pas dans les liens de partage plus bas, que le
    titre de l'article "arrive" réellement sur ces deux réseaux.
--}}
@section('meta')
<meta property="og:type" content="article">
<meta property="og:title" content="{{ $post->title }}">
<meta property="og:description" content="{{ $post->excerpt(200) }}">
<meta property="og:url" content="{{ route('blog.show', $post) }}">
@if ($post->image_path)
<meta property="og:image" content="{{ \Illuminate\Support\Facades\Storage::url($post->image_path) }}">
@endif
<meta name="twitter:card" content="{{ $post->image_path ? 'summary_large_image' : 'summary' }}">
<meta name="twitter:title" content="{{ $post->title }}">
<meta name="twitter:description" content="{{ $post->excerpt(200) }}">
@endsection

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:760px;">
    <a href="{{ route('blog.index') }}" class="link" style="font-size:13px; color:var(--gray-600); margin-bottom:24px; display:inline-block;">← Retour au blog</a>

    <div style="font-size:12px; color:var(--gray-500); margin-bottom:10px;">{{ $post->publish_at->translatedFormat('d F Y') }}</div>
    <div class="serif" style="font-weight:900; font-size:38px; margin-bottom:24px;">{{ $post->title }}</div>

    @if ($post->image_path)
        <div style="margin-bottom:32px;">
            <x-blog-thumb :path="$post->image_path" :label="$post->title" aspect="16 / 9" zoomable />
        </div>
    @endif

    <div style="font-size:16px; line-height:1.8; color:var(--gray-700); margin-bottom:40px;">
        {!! $post->content !!}
    </div>

    <div style="display:flex; align-items:center; gap:16px; padding:20px 0; border-top:1px solid var(--line); border-bottom:1px solid var(--line); margin-bottom:16px;">
        @auth
            <form method="POST" action="{{ route('blog.like', $post) }}">
                @csrf
                <button type="submit" class="btn {{ $userHasLiked ? 'btn-primary' : 'btn-outline' }} btn-small">
                    {{ $userHasLiked ? '❤️ Aimé' : '🤍 J\'aime' }} ({{ $post->likes->count() }})
                </button>
            </form>
        @else
            <div style="font-size:13px; color:var(--gray-600);">❤️ {{ $post->likes->count() }} — <a href="{{ route('login') }}" class="link" style="color:var(--orange); font-weight:600;">Connectez-vous</a> pour aimer cet article.</div>
        @endauth
    </div>

    @if ($post->likes->isNotEmpty())
        <div style="font-size:13px; color:var(--gray-600); margin-bottom:40px;">
            Ont aimé cet article : {{ $post->likes->map(fn ($like) => $like->user->shortDisplayName())->join(', ') }}
        </div>
    @endif

    <div style="padding-bottom:32px; margin-bottom:40px; border-bottom:1px solid var(--line);">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.1em; text-transform:uppercase; color:var(--gray-600); margin-bottom:14px;">Partager cet article</div>
        <div style="display:flex; gap:10px; flex-wrap:wrap;">
            <a href="https://www.facebook.com/sharer/sharer.php?u={{ urlencode(route('blog.show', $post)) }}&quote={{ urlencode($post->title) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">Facebook</a>
            <a href="https://twitter.com/intent/tweet?url={{ urlencode(route('blog.show', $post)) }}&text={{ urlencode($post->title) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">X</a>
            <a href="https://www.linkedin.com/sharing/share-offsite/?url={{ urlencode(route('blog.show', $post)) }}" target="_blank" rel="noopener" class="btn btn-outline btn-small link">LinkedIn</a>
            <button type="button" id="instagram-share" class="btn btn-outline btn-small" data-share-url="{{ route('blog.show', $post) }}" data-share-title="{{ $post->title }}">Instagram</button>
        </div>
        <div id="instagram-share-note" style="display:none; font-size:12px; color:var(--green); margin-top:10px;">Lien copié ! Instagram ne permet pas le partage direct d'un lien : collez-le dans votre story ou votre bio.</div>
    </div>

    <div class="serif" style="font-weight:700; font-size:24px; margin-bottom:20px;">Commentaires</div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif

    @auth
        <form method="POST" action="{{ route('blog.comments.store', $post) }}" style="display:flex; flex-direction:column; gap:12px; margin-bottom:32px;">
            @csrf
            @error('body')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <textarea name="body" class="field" rows="4" placeholder="Votre commentaire...">{{ old('body') }}</textarea>
            <div style="font-size:12px; color:var(--gray-500);">Votre commentaire sera visible une fois validé.</div>
            <button type="submit" class="btn btn-primary btn-small" style="align-self:flex-start;">Envoyer</button>
        </form>
    @else
        <p style="font-size:14px; color:var(--gray-600); margin-bottom:32px;"><a href="{{ route('login') }}" class="link" style="color:var(--orange); font-weight:600;">Connectez-vous</a> pour laisser un commentaire.</p>
    @endauth

    @forelse ($post->approvedComments as $comment)
        <div style="padding:16px 0; border-bottom:1px solid var(--line-soft);">
            <div style="font-size:13px; font-weight:600; margin-bottom:4px;">{{ $comment->user->shortDisplayName() }} <span style="font-weight:400; color:var(--gray-500);">— {{ $comment->created_at->translatedFormat('d F Y') }}</span></div>
            <div style="font-size:14px; color:var(--gray-700); line-height:1.6;">{{ $comment->body }}</div>
        </div>
    @empty
        <p style="font-size:14px; color:var(--gray-600);">Aucun commentaire pour le moment.</p>
    @endforelse
</div>

@if ($post->image_path)
<div class="lightbox" id="cover-lightbox" role="dialog" aria-modal="true" aria-label="Aperçu de l'image">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Fermer">✕</button>
    <div class="lightbox-figure">
        <img class="lightbox-img" id="lightbox-img" src="" alt="">
        <div class="lightbox-caption" id="lightbox-caption"></div>
    </div>
</div>
<script>
(function () {
    var trigger = document.querySelector('.cover-zoom-trigger');
    if (! trigger) return;

    var lightbox = document.getElementById('cover-lightbox');
    var imgEl = document.getElementById('lightbox-img');
    var captionEl = document.getElementById('lightbox-caption');
    var closeBtn = document.getElementById('lightbox-close');
    var lastFocused = null;

    function open() {
        lastFocused = document.activeElement;
        imgEl.src = trigger.dataset.lightboxSrc;
        imgEl.alt = trigger.dataset.lightboxLabel || '';
        captionEl.textContent = trigger.dataset.lightboxLabel || '';
        lightbox.classList.add('is-open');
        document.body.style.overflow = 'hidden';
        closeBtn.focus();
    }

    function close() {
        lightbox.classList.remove('is-open');
        document.body.style.overflow = '';
        imgEl.src = '';
        if (lastFocused) lastFocused.focus();
    }

    trigger.addEventListener('click', open);
    closeBtn.addEventListener('click', close);
    lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) close();
    });
    document.addEventListener('keydown', function (e) {
        if (lightbox.classList.contains('is-open') && e.key === 'Escape') close();
    });
})();
</script>
@endif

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
