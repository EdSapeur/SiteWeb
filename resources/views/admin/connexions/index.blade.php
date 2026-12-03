@extends('layouts.app')

@section('title', 'Connexions — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="connexions" />

    <div class="serif" style="font-weight:900; font-size:30px; margin:28px 0;">50 dernières connexions</div>

    @if ($loginLogs->isEmpty())
        <p style="color:var(--gray-600); font-size:14px;">Aucune connexion enregistrée pour le moment.</p>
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
</div>
@endsection
