@extends('layouts.app')

@section('title', 'Le catalogue — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">
        {{ $books->count() }} roman{{ $books->count() > 1 ? 's' : '' }}
    </div>
    <div class="serif" style="font-weight:900; font-size:42px; margin-bottom:32px;">Le catalogue</div>

    <form method="GET" style="display:flex; align-items:center; gap:14px; flex-wrap:wrap; margin-bottom:48px; padding-bottom:28px; border-bottom:1px solid var(--line);">
        <input type="text" name="q" value="{{ $query }}" placeholder="Rechercher un titre…" class="field" style="min-width:260px; width:auto;">
        <div style="display:flex; gap:8px; flex-wrap:wrap;">
            @foreach ($statusFilters as $f)
                <button type="submit" name="statut" value="{{ $f }}" class="chip @if($status === $f) active @endif" style="border:none;">{{ $f }}</button>
            @endforeach
        </div>
    </form>

    @if ($books->isEmpty())
        <p style="color:var(--gray-600);">Aucun roman ne correspond à votre recherche.</p>
    @endif

    <div class="book-grid cols-4">
        @foreach ($books as $book)
            <x-book-card :book="$book" :catalogue="true" />
        @endforeach
    </div>
</div>
@endsection
