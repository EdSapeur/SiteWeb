<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class ReviewController extends Controller
{
    public function store(Request $request, Book $book)
    {
        if (! auth()->check()) {
            return redirect()->route('login')->with('status', 'Connectez-vous pour laisser un avis.');
        }

        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'body' => ['required', 'string', 'max:2000'],
        ]);

        $book->reviews()->create([
            'user_id' => $request->user()->id,
            'author_name' => $request->user()->name,
            'rating' => $data['rating'],
            'body' => $data['body'],
            'status' => 'en_attente',
        ]);

        return redirect()->route('book.show', $book)
            ->with('status', 'Merci, votre avis a bien été envoyé et sera publié après modération.');
    }
}
