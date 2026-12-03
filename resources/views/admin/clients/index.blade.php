@extends('layouts.app')

@section('title', 'Clients — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="clients" />

    <div style="display:flex; justify-content:space-between; align-items:center; gap:20px; flex-wrap:wrap; margin-bottom:28px;">
        <form method="GET" action="{{ route('admin.clients.index') }}" style="display:flex; gap:10px; align-items:center;">
            @if ($perPage !== \App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS[0])
                <input type="hidden" name="par_page" value="{{ $perPage }}">
            @endif
            <input type="text" name="recherche" value="{{ $recherche }}" placeholder="Rechercher un client par nom…" class="field" style="min-width:260px;">
            <button type="submit" class="btn btn-outline btn-small">Rechercher</button>
            @if ($recherche !== '')
                <a href="{{ route('admin.clients.index', array_filter(['par_page' => $perPage !== \App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS[0] ? $perPage : null])) }}" class="link" style="font-size:12px; color:var(--gray-600);">Réinitialiser</a>
            @endif
        </form>
        <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--gray-600);">
            Clients par page :
            @foreach (\App\Http\Controllers\Admin\ClientAdminController::PER_PAGE_OPTIONS as $n)
                <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
            @endforeach
        </div>
    </div>

    <div style="display:flex; flex-direction:column;">
        <div class="table-row-head" style="grid-template-columns:2fr 0.6fr 0.8fr 0.6fr 1.1fr;">
            <div>Nom</div><div>Cmd.</div><div>Total</div><div>SAP</div><div>RGPD</div>
        </div>
        @forelse ($clients as $c)
            <div class="table-row" style="grid-template-columns:2fr 0.6fr 0.8fr 0.6fr 1.1fr;">
                <div>
                    <a href="{{ route('admin.clients.show', $c) }}" class="link" style="font-weight:600; color:var(--ink);">{{ $c->name }}</a>
                </div>
                <div>{{ $c->orders_count }}</div>
                <div>{{ eur($c->spent ?? 0) }}</div>
                <div>{{ $c->sap_balance }}</div>
                <div style="display:flex; gap:14px; align-items:center;">
                    <a href="{{ route('admin.clients.export', $c) }}" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">Exporter</a>
                    <form method="POST" action="{{ route('admin.clients.destroy', $c) }}" onsubmit="return confirm('Supprimer ce client et toutes ses données ?');">
                        @csrf @method('DELETE')
                        <button type="submit" class="link" style="font-size:12px; color:var(--red); font-weight:600; background:none; border:none; cursor:pointer; padding:0;">Supprimer</button>
                    </form>
                </div>
            </div>
        @empty
            <p style="color:var(--gray-600); padding-top:24px;">
                @if ($recherche !== '')
                    Aucun client ne correspond à « {{ $recherche }} ».
                @else
                    Aucun client pour le moment.
                @endif
            </p>
        @endforelse
    </div>

    @if ($clients->hasPages())
        <div style="display:flex; gap:14px; margin-top:40px; justify-content:center; align-items:center;">
            @if ($clients->onFirstPage())
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
            @else
                <a href="{{ $clients->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
            @endif
            <span style="font-size:13px; color:var(--gray-600);">Page {{ $clients->currentPage() }} / {{ $clients->lastPage() }}</span>
            @if ($clients->hasMorePages())
                <a href="{{ $clients->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
            @else
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
            @endif
        </div>
    @endif
</div>
@endsection
