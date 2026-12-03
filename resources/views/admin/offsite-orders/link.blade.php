@extends('layouts.app')

@section('title', 'Rattacher '.$offsiteOrder->ref.' — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px; max-width:640px;">
    <x-admin-header active="offsite-orders" />

    <a href="{{ route('admin.offsite-orders.index') }}" class="link" style="display:block; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase; color:var(--gray-700); margin:8px 0 28px;">← Retour aux commandes hors site</a>

    <div class="serif" style="font-weight:900; font-size:28px; margin-bottom:8px;">Rattacher {{ $offsiteOrder->ref }}</div>
    <p style="font-size:14px; color:var(--gray-700); margin-bottom:28px;">
        Destinataire déclaré : <strong>{{ $offsiteOrder->recipientName() }}</strong> — {{ $offsiteOrder->natureLabel() }}, {{ eur($offsiteOrder->total) }}
    </p>

    @if ($offsiteOrder->user)
        <div style="padding:16px 20px; background:#11111108; margin-bottom:28px; font-size:14px;">
            Actuellement rattachée à <strong>{{ $offsiteOrder->user->name }}</strong> ({{ $offsiteOrder->user->email }}).
            <form method="POST" action="{{ route('admin.offsite-orders.link', $offsiteOrder) }}" style="margin-top:10px;">
                @csrf
                <input type="hidden" name="user_id" value="">
                <button type="submit" class="link" style="font-size:12px; color:var(--red); font-weight:600; background:none; border:none; cursor:pointer; padding:0;">Détacher de ce compte</button>
            </form>
        </div>
    @endif

    <form method="GET" action="{{ route('admin.offsite-orders.link.show', $offsiteOrder) }}" style="display:flex; gap:10px; margin-bottom:24px;">
        <input type="text" name="recherche" value="{{ $recherche }}" placeholder="Rechercher un client par nom…" class="field" style="flex:1;" autofocus>
        <button type="submit" class="btn btn-outline btn-small">Rechercher</button>
    </form>

    @if ($recherche !== '')
        @if ($resultats->isEmpty())
            <p style="color:var(--gray-600); font-size:14px;">Aucun client ne correspond à « {{ $recherche }} ».</p>
        @else
            <div style="display:flex; flex-direction:column; gap:10px;">
                @foreach ($resultats as $u)
                    <div style="display:flex; justify-content:space-between; align-items:center; padding:12px 16px; border:1px solid #11111126; font-size:14px;">
                        <div>
                            <div style="font-weight:600;">{{ $u->name }}</div>
                            <div style="color:var(--gray-600); font-size:12px;">{{ $u->email }}</div>
                        </div>
                        <form method="POST" action="{{ route('admin.offsite-orders.link', $offsiteOrder) }}">
                            @csrf
                            <input type="hidden" name="user_id" value="{{ $u->id }}">
                            <button type="submit" class="btn btn-outline btn-small">Rattacher</button>
                        </form>
                    </div>
                @endforeach
            </div>
        @endif
    @endif
</div>
@endsection
