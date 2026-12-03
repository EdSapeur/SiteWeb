@props(['book', 'corner' => true])
@if ($book->is_new)
    <div class="badge badge-new @if($corner) badge-corner @else badge-inline @endif">Nouveauté</div>
@elseif ($book->isUpcoming())
    <div class="badge badge-upcoming @if($corner) badge-corner @else badge-inline @endif">Prochainement</div>
@elseif ($book->isOutOfStock())
    <div class="badge badge-outofstock @if($corner) badge-corner @else badge-inline @endif">Épuisé</div>
@elseif ($book->isPreorder())
    <div class="badge badge-precommande @if($corner) badge-corner @else badge-inline @endif">Précommande</div>
@endif
