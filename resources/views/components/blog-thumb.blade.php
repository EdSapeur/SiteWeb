@props(['path' => null, 'label' => null, 'zoomable' => false, 'aspect' => '16 / 9'])
{{--
    Styles répétés en inline (en plus de la classe .blog-thumb dans
    public/css/app.css) : filet de sécurité si jamais le fichier CSS mis à
    jour n'était pas encore chargé par le navigateur (cache) — l'image
    reste correctement contenue dans tous les cas plutôt que de s'afficher
    à sa taille réelle, potentiellement énorme.

    object-fit:contain (plutôt que "cover") : l'image doit être visible en
    entier dans la vignette, quitte à laisser des bords vides de part et
    d'autre — jamais recadrée/coupée.
--}}
<div class="blog-thumb" style="aspect-ratio:{{ $aspect }}; width:100%; overflow:hidden; border-radius:2px; border:1px solid var(--line); background:#ffffff60; display:flex; align-items:center; justify-content:center;">
    @if ($path)
        @if ($zoomable)
            <button type="button" class="cover-zoom-trigger" data-lightbox-src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" data-lightbox-label="{{ $label }}" aria-label="Agrandir : {{ $label }}" style="position:relative; display:block; width:100%; height:100%; padding:0; border:none; background:none; cursor:zoom-in;">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" alt="{{ $label }}" style="width:100%; height:100%; object-fit:contain; display:block;">
                <span class="cover-zoom-icon" aria-hidden="true">⤢</span>
            </button>
        @else
            <img src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" alt="{{ $label }}" style="width:100%; height:100%; object-fit:contain; display:block;">
        @endif
    @endif
</div>
