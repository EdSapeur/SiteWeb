@extends('layouts.app')

@section('title', $book->title.' — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:56px 56px 96px; max-width:1200px;">
    <a href="{{ route('catalogue') }}" class="link" style="display:block; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-700); margin-bottom:40px;">← Retour au catalogue</a>

    <x-badge :book="$book" :corner="false" />

    <div style="display:grid; grid-template-columns:340px 1fr; gap:64px;" class="grid-2">
        <div style="display:flex; flex-direction:column; gap:24px;">
            <div style="display:flex; gap:16px; align-items:flex-start;">
                <x-cover :path="$book->cover_path" placeholder="Couverture (1ère de couverture)" :flex="true" zoomable label="Couverture" />
                <x-cover :path="$book->back_cover_path" placeholder="4ème de couverture" :flex="true" zoomable label="4ème de couverture" />
            </div>
            <div style="display:flex; gap:32px; font-size:13px; color:var(--gray-700); padding:20px 0; border-top:1px solid var(--line); border-bottom:1px solid var(--line);">
                <div><div style="font-weight:700; text-transform:uppercase; letter-spacing:0.06em; font-size:11px; color:var(--ink);">Pages</div><div>{{ $book->pagesLabel() }}</div></div>
                <div><div style="font-weight:700; text-transform:uppercase; letter-spacing:0.06em; font-size:11px; color:var(--ink);">Prix</div><div>{{ $book->priceLabel() }}</div></div>
                <div><div style="font-weight:700; text-transform:uppercase; letter-spacing:0.06em; font-size:11px; color:var(--ink);">ISBN</div><div>{{ $book->isbn ?: 'À compléter' }}</div></div>
            </div>
            @if ($book->isPurchasable() && $book->price !== null)
                <form method="POST" action="{{ route('panier.add', $book) }}">
                    @csrf
                    <button type="submit" class="btn btn-primary" style="width:100%;">{{ $book->isPreorder() ? 'Précommander' : 'Ajouter au panier' }}</button>
                </form>
            @else
                <div class="btn" style="width:100%; background:#11111112; color:var(--gray-500); cursor:default;">
                    {{ $book->isUpcoming() ? 'Disponible à la sortie' : 'Indisponible' }}
                </div>
            @endif
        </div>

        <div style="display:flex; flex-direction:column; gap:22px; max-width:640px;">
            <div style="display:flex; align-items:center; justify-content:space-between; gap:20px; flex-wrap:wrap;">
                <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Roman</div>
                <div style="display:flex; align-items:center; gap:10px;">
                    @if ($book->reviewCount() > 0)
                        <span style="color:var(--orange); font-size:16px; letter-spacing:0.1em;">{{ str_repeat('★', round($book->averageRating())) }}{{ str_repeat('☆', 5 - round($book->averageRating())) }}</span>
                        <span style="font-size:13px; color:var(--gray-600);">{{ $book->averageRating() }} · {{ $book->reviewCount() }} avis</span>
                    @else
                        <span style="font-size:13px; color:var(--gray-600);">Pas encore d'avis</span>
                    @endif
                </div>
            </div>
            <div class="serif" style="font-weight:900; font-size:42px; line-height:1.15;">{{ $book->title }}</div>
            <div style="font-size:16px; line-height:1.8; color:var(--gray-700); white-space:pre-line;">{{ $book->synopsis ?: 'Résumé à venir.' }}</div>

            <div style="display:flex; flex-direction:column; gap:20px; margin-top:24px; padding-top:28px; border-top:1px solid var(--line);">
                <div class="serif" style="font-weight:700; font-size:22px;">Avis des lecteurs</div>

                @forelse ($reviews as $review)
                    <div style="display:flex; flex-direction:column; gap:8px;">
                        <div style="display:flex; align-items:baseline; gap:12px; flex-wrap:wrap;">
                            <span style="color:var(--orange); font-size:14px; letter-spacing:0.1em;">{{ $review->stars() }}</span>
                            <span style="font-size:13px; font-weight:600;">{{ $review->author_name }}</span>
                            <span style="font-size:12px; color:#888888;">{{ $review->created_at->translatedFormat('d F Y') }}</span>
                        </div>
                        <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">{{ $review->body }}</div>
                    </div>
                @empty
                    <p style="font-size:14px; color:var(--gray-600);">Aucun avis pour le moment — soyez le premier à en laisser un.</p>
                @endforelse

                @auth
                    <form method="POST" action="{{ route('reviews.store', $book) }}" style="display:flex; flex-direction:column; gap:12px; margin-top:8px; padding-top:20px; border-top:1px solid var(--line-soft);">
                        @csrf
                        <div class="serif" style="font-weight:600; font-size:16px;">Laisser un avis</div>
                        @error('rating')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
                        <select name="rating" class="field" style="width:auto;">
                            @for ($i = 5; $i >= 1; $i--)
                                <option value="{{ $i }}">{{ $i }} étoile{{ $i > 1 ? 's' : '' }}</option>
                            @endfor
                        </select>
                        <textarea name="body" rows="3" class="field" placeholder="Votre avis…" required>{{ old('body') }}</textarea>
                        <button type="submit" class="btn btn-outline btn-small" style="align-self:flex-start;">Envoyer mon avis</button>
                    </form>
                @else
                    <a href="{{ route('login') }}" class="btn btn-outline btn-small link" style="align-self:flex-start;">Laisser un avis</a>
                @endauth
            </div>
        </div>
    </div>

    <div style="display:flex; justify-content:space-between; margin-top:80px; padding-top:32px; border-top:1px solid var(--line);">
        <div>
            @if ($prevBook)
                <a href="{{ route('book.show', $prevBook) }}" class="link" style="font-size:13px; color:var(--gray-700);">← {{ $prevBook->title }}</a>
            @endif
        </div>
        <div>
            @if ($nextBook)
                <a href="{{ route('book.show', $nextBook) }}" class="link" style="font-size:13px; color:var(--gray-700); text-align:right;">{{ $nextBook->title }} →</a>
            @endif
        </div>
    </div>
</div>

<div class="lightbox" id="cover-lightbox" role="dialog" aria-modal="true" aria-label="Aperçu de l'image">
    <button type="button" class="lightbox-close" id="lightbox-close" aria-label="Fermer">✕</button>
    <button type="button" class="lightbox-nav lightbox-prev" id="lightbox-prev" aria-label="Image précédente">‹</button>
    <div class="lightbox-figure">
        <img class="lightbox-img" id="lightbox-img" src="" alt="">
        <div class="lightbox-caption" id="lightbox-caption"></div>
    </div>
    <button type="button" class="lightbox-nav lightbox-next" id="lightbox-next" aria-label="Image suivante">›</button>
</div>
<script>
(function () {
    var triggers = Array.prototype.slice.call(document.querySelectorAll('.cover-zoom-trigger'));
    if (! triggers.length) return;

    var images = triggers.map(function (el) {
        return { src: el.dataset.lightboxSrc, label: el.dataset.lightboxLabel || '' };
    });

    var lightbox = document.getElementById('cover-lightbox');
    var imgEl = document.getElementById('lightbox-img');
    var captionEl = document.getElementById('lightbox-caption');
    var prevBtn = document.getElementById('lightbox-prev');
    var nextBtn = document.getElementById('lightbox-next');
    var closeBtn = document.getElementById('lightbox-close');
    var currentIndex = 0;
    var lastFocused = null;

    function render() {
        var current = images[currentIndex];
        imgEl.src = current.src;
        imgEl.alt = current.label;
        captionEl.textContent = current.label;
        var multiple = images.length > 1;
        prevBtn.hidden = ! multiple;
        nextBtn.hidden = ! multiple;
    }

    function open(index) {
        currentIndex = index;
        lastFocused = document.activeElement;
        render();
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

    function step(delta) {
        currentIndex = (currentIndex + delta + images.length) % images.length;
        render();
    }

    triggers.forEach(function (el, index) {
        el.addEventListener('click', function () { open(index); });
    });

    closeBtn.addEventListener('click', close);
    prevBtn.addEventListener('click', function () { step(-1); });
    nextBtn.addEventListener('click', function () { step(1); });

    lightbox.addEventListener('click', function (e) {
        if (e.target === lightbox) close();
    });

    document.addEventListener('keydown', function (e) {
        if (! lightbox.classList.contains('is-open')) return;
        if (e.key === 'Escape') close();
        if (e.key === 'ArrowLeft') step(-1);
        if (e.key === 'ArrowRight') step(1);
    });
})();
</script>
@endsection
