<?php

namespace App\Http\Controllers;

use App\Models\Book;

class BookController extends Controller
{
    public function __invoke(Book $book)
    {
        abort_if($book->isWriting(), 404);

        $prevBook = Book::visibleToPublic()->where('position', '<', $book->position)->orderByDesc('position')->first();
        $nextBook = Book::visibleToPublic()->where('position', '>', $book->position)->orderBy('position')->first();

        return view('books.show', [
            'book' => $book,
            'prevBook' => $prevBook,
            'nextBook' => $nextBook,
            'reviews' => $book->publishedReviews()->get(),
        ]);
    }
}
