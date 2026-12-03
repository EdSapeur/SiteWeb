@props(['book', 'catalogue' => false])
<a href="{{ route('book.show', $book) }}" class="book-card link @if($catalogue) catalogue-card @endif" style="position:relative;">
    <x-badge :book="$book" />
    <x-cover :path="$book->cover_path" placeholder="Couverture à venir" />
    <div>
        <div class="title serif">{{ $book->title }}</div>
        @if ($catalogue)
            <div class="meta">{{ $book->pagesLabel() }} · {{ $book->priceLabel() }}</div>
        @endif
    </div>
</a>
