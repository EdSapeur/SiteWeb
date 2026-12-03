@extends('layouts.app')

@section('title', 'Manuscrits de '.$client->name.' — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <x-admin-header active="clients" />

    <a href="{{ route('admin.clients.index') }}" class="link" style="display:block; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-700); margin-bottom:28px;">← Retour aux clients</a>

    <div class="serif" style="font-weight:700; font-size:26px; margin-bottom:6px;">Manuscrits envoyés par {{ $client->name }}</div>
    <div style="font-size:13px; color:var(--gray-600); margin-bottom:28px;">{{ $client->email }}</div>

    <div style="display:flex; flex-direction:column;">
        <div class="table-row-head" style="grid-template-columns:0.8fr 1.6fr 1fr 1fr 0.8fr;">
            <div>Référence</div><div>Titre</div><div>État</div><div>Envoyé le</div><div>Fichier</div>
        </div>
        @forelse ($manuscripts as $manuscript)
            <div class="table-row" style="grid-template-columns:0.8fr 1.6fr 1fr 1fr 0.8fr;">
                <div style="font-weight:600;">{{ $manuscript->ref }}</div>
                <div>{{ $manuscript->title }}</div>
                <div>{{ $manuscript->statusLabel() }}</div>
                <div style="color:var(--gray-600);">{{ $manuscript->created_at->translatedFormat('d F Y') }}</div>
                <div>
                    @if ($manuscript->file_path)
                        <a href="{{ \Illuminate\Support\Facades\Storage::url($manuscript->file_path) }}" target="_blank" class="link" style="font-size:12px; color:var(--orange); font-weight:600;">PDF ↓</a>
                    @else
                        <span style="color:var(--gray-500); font-size:12px;">—</span>
                    @endif
                </div>
            </div>
            @if ($manuscript->message)
                <div style="padding:12px 0 20px; font-size:13px; color:var(--gray-700); line-height:1.6; border-bottom:1px solid var(--line-soft);">{{ $manuscript->message }}</div>
            @endif
        @empty
            <p style="color:var(--gray-600); padding-top:24px;">Aucun manuscrit envoyé par ce client.</p>
        @endforelse
    </div>
</div>
@endsection
