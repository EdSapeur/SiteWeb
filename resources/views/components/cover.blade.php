@props(['path' => null, 'placeholder' => 'Couverture à venir', 'flex' => false, 'zoomable' => false, 'label' => null])
<div class="cover @if($flex) cover-flex @endif">
    @if ($path)
        @if ($zoomable)
            <button type="button" class="cover-zoom-trigger" data-lightbox-src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" data-lightbox-label="{{ $label }}" aria-label="Agrandir : {{ $label }}">
                <img src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" alt="">
                <span class="cover-zoom-icon" aria-hidden="true">⤢</span>
            </button>
        @else
            <img src="{{ \Illuminate\Support\Facades\Storage::url($path) }}" alt="">
        @endif
    @else
        <div class="placeholder">{{ $placeholder }}</div>
    @endif
</div>
