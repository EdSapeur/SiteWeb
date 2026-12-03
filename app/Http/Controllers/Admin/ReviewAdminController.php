<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Review;

class ReviewAdminController extends Controller
{
    public function index()
    {
        return view('admin.reviews.index', [
            'reviews' => Review::with('book')->latest()->get(),
        ]);
    }

    public function publish(Review $review)
    {
        $review->update(['status' => 'publie']);

        return redirect()->route('admin.reviews.index')->with('status', 'Avis publié.');
    }

    public function destroy(Review $review)
    {
        $review->delete();

        return redirect()->route('admin.reviews.index')->with('status', 'Avis supprimé.');
    }
}
