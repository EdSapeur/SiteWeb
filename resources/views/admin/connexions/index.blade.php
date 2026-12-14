@extends('layouts.app')

@section('title', 'Connexions — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="connexions" />

    <div class="serif" style="font-weight:900; font-size:30px; margin:28px 0;">Connexions au site</div>

    <div style="display:flex; justify-content:space-between; align-items:flex-end; gap:20px; flex-wrap:wrap; margin-bottom:28px;">
        <form method="GET" action="{{ route('admin.connexions.index') }}" style="display:flex; gap:10px; align-items:flex-end; flex-wrap:wrap;">
            @if ($perPage !== \App\Http\Controllers\Admin\LoginLogAdminController::PER_PAGE_OPTIONS[0])
                <input type="hidden" name="par_page" value="{{ $perPage }}">
            @endif
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Client</label>
                <input type="text" name="recherche" value="{{ $recherche }}" placeholder="Nom du client…" class="field" style="min-width:220px;">
            </div>
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Du</label>
                <input type="date" name="date_debut" value="{{ $dateDebut }}" class="field">
            </div>
            <div>
                <label style="display:block; font-size:12px; color:var(--gray-600); margin-bottom:4px;">Au</label>
                <input type="date" name="date_fin" value="{{ $dateFin }}" class="field">
            </div>
            <button type="submit" class="btn btn-outline btn-small">Rechercher</button>
            @if ($recherche !== '' || $dateDebut !== '' || $dateFin !== '')
                <a href="{{ route('admin.connexions.index', array_filter(['par_page' => $perPage !== \App\Http\Controllers\Admin\LoginLogAdminController::PER_PAGE_OPTIONS[0] ? $perPage : null])) }}" class="link" style="font-size:12px; color:var(--gray-600);">Réinitialiser</a>
            @endif
        </form>
        <div style="display:flex; align-items:center; gap:10px; font-size:13px; color:var(--gray-600);">
            Connexions par page :
            @foreach (\App\Http\Controllers\Admin\LoginLogAdminController::PER_PAGE_OPTIONS as $n)
                <a href="{{ request()->fullUrlWithQuery(['par_page' => $n, 'page' => 1]) }}" class="link" style="font-weight:{{ $perPage === $n ? '700' : '400' }}; color:{{ $perPage === $n ? 'var(--orange)' : 'var(--gray-600)' }};">{{ $n }}</a>
            @endforeach
        </div>
    </div>

    @if ($loginLogs->isEmpty())
        <p style="color:var(--gray-600); font-size:14px;">
            @if ($recherche !== '' || $dateDebut !== '' || $dateFin !== '')
                Aucune connexion ne correspond à cette recherche.
            @else
                Aucune connexion enregistrée pour le moment.
            @endif
        </p>
    @else
        <div style="display:flex; flex-direction:column;">
            <div class="table-row-head" style="grid-template-columns:1.4fr 1fr;">
                <div>Client</div><div>Date de connexion</div>
            </div>
            @foreach ($loginLogs as $loginLog)
                <div class="table-row" style="grid-template-columns:1.4fr 1fr;">
                    <div style="font-weight:600;">
                        <a href="{{ route('admin.clients.show', $loginLog->user) }}" class="link" style="color:var(--ink);">{{ $loginLog->user->name }}</a>
                    </div>
                    <div style="color:var(--gray-600);">{{ $loginLog->logged_at->translatedFormat('d F Y à H:i') }}</div>
                </div>
            @endforeach
        </div>
    @endif

    @if ($loginLogs->hasPages())
        <div style="display:flex; gap:14px; margin-top:40px; justify-content:center; align-items:center;">
            @if ($loginLogs->onFirstPage())
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Précédent</span>
            @else
                <a href="{{ $loginLogs->previousPageUrl() }}" class="btn btn-outline btn-small link">Précédent</a>
            @endif
            <span style="font-size:13px; color:var(--gray-600);">Page {{ $loginLogs->currentPage() }} / {{ $loginLogs->lastPage() }}</span>
            @if ($loginLogs->hasMorePages())
                <a href="{{ $loginLogs->nextPageUrl() }}" class="btn btn-outline btn-small link">Suivant</a>
            @else
                <span class="btn btn-outline btn-small" style="opacity:0.4;">Suivant</span>
            @endif
        </div>
    @endif
</div>
@endsection
