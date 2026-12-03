@extends('layouts.app')

@section('title', 'Romans & stocks — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="books" />

    <div style="display:flex; flex-direction:column;">
        <div style="display:flex; justify-content:space-between; align-items:center; margin-bottom:28px;">
            <div style="font-size:13px; color:var(--gray-600);">Seuil d'alerte réimpression : 20 exemplaires par défaut</div>
            <a href="{{ route('admin.books.create') }}" class="btn btn-primary btn-small link">+ Ajouter un roman</a>
        </div>
        <div class="table-row-head" style="grid-template-columns:2fr 0.7fr 0.7fr 1fr 0.6fr;">
            <div>Titre</div><div>Prix</div><div>Stock</div><div>Statut</div><div></div>
        </div>
        @foreach ($books as $b)
            <div class="table-row" style="grid-template-columns:2fr 0.7fr 0.7fr 1fr 0.6fr;">
                <div class="serif" style="font-weight:600; font-size:16px;">{{ $b->title }}</div>
                <div>{{ $b->priceLabel() }}</div>
                <div style="{{ $b->isLowStock() ? 'color:var(--orange); font-weight:700;' : 'color:var(--gray-700);' }}">{{ $b->stock }}</div>
                <div>
                    <span class="status-pill" style="background:{{ $b->statusColor() }};">{{ $b->statusLabel() }}</span>
                </div>
                <a href="{{ route('admin.books.edit', $b) }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">Modifier</a>
            </div>
        @endforeach
    </div>
</div>
@endsection
