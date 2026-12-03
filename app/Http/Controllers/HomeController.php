<?php

namespace App\Http\Controllers;

use App\Models\Book;
use App\Models\BlogPost;

class HomeController extends Controller
{
    public function __invoke()
    {
        $books = Book::visibleToPublic()->orderBy('position')->get();

        return view('home', [
            'heroBooks' => $books->take(3),
            'books' => $books,
            'upcomingBooks' => Book::visibleToPublic()->upcomingRelease()->orderBy('release_date')->get(),
            'latestPost' => BlogPost::published()->orderByDesc('publish_at')->first(),
            'activePromoCode' => auth()->user()?->activePromoCode(),
        ]);
    }
}
