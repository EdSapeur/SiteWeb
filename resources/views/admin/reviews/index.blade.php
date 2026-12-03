@extends('layouts.app')

@section('title', 'Avis — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="reviews" />

    <div style="display:flex; flex-direction:column; gap:20px; max-width:860px;">
        @forelse ($reviews as $r)
            <div style="border:1px solid #11111126; padding:24px; display:flex; flex-direction:column; gap:12px;">
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; flex-wrap:wrap;">
                    <div style="display:flex; align-items:baseline; gap:14px;">
                        <span class="serif" style="font-weight:600; font-size:17px;">{{ $r->book->title }}</span>
                        <span style="color:var(--orange); font-size:15px; letter-spacing:0.1em;">{{ $r->stars() }}</span>
                    </div>
                    <span class="status-pill" style="background:{{ $r->status === 'publie' ? 'var(--green)' : 'var(--orange)' }};">{{ $r->status === 'publie' ? 'Publié' : 'En attente' }}</span>
                </div>
                <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">{{ $r->body }}</div>
                <div style="display:flex; justify-content:space-between; align-items:center; gap:16px; padding-top:12px; border-top:1px solid var(--line-soft); flex-wrap:wrap;">
                    <div style="font-size:12px; color:var(--gray-600);">{{ $r->author_name }} · {{ $r->created_at->format('d/m/Y') }}</div>
                    <div style="display:flex; gap:18px;">
                        @if ($r->status !== 'publie')
                            <form method="POST" action="{{ route('admin.reviews.publish', $r) }}">
                                @csrf
                                <button type="submit" class="link" style="font-size:12px; font-weight:600; color:var(--green); background:none; border:none; cursor:pointer; padding:0;">Publier</button>
                            </form>
                        @endif
                        <form method="POST" action="{{ route('admin.reviews.destroy', $r) }}" onsubmit="return confirm('Supprimer cet avis ?');">
                            @csrf @method('DELETE')
                            <button type="submit" class="link" style="font-size:12px; font-weight:600; color:var(--red); background:none; border:none; cursor:pointer; padding:0;">Supprimer</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <p style="color:var(--gray-600);">Aucun avis pour le moment.</p>
        @endforelse
    </div>
</div>
@endsection
