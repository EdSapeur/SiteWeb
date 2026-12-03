<?php

namespace App\Http\Controllers;

use App\Models\Book;
use Illuminate\Http\Request;

class CatalogueController extends Controller
{
    public function __invoke(Request $request)
    {
        $query = trim((string) $request->get('q', ''));
        $status = $request->get('statut', 'Tous');

        $books = Book::visibleToPublic()
            ->orderBy('position')
            ->when($query !== '', fn ($q) => $q->where('title', 'like', '%'.$query.'%'))
            ->when($status === 'Disponible', fn ($q) => $q->where('status', 'disponible'))
            ->when($status === 'À paraître', fn ($q) => $q->where('status', 'a_paraitre'))
            ->when($status === 'Épuisé', fn ($q) => $q->where('status', 'epuise'))
            ->when($status === 'Précommande', fn ($q) => $q->where('status', 'precommande'))
            ->get();

        return view('catalogue.index', [
            'books' => $books,
            'query' => $query,
            'status' => $status,
            'statusFilters' => ['Tous', 'Disponible', 'À paraître', 'Précommande', 'Épuisé'],
        ]);
    }
}
