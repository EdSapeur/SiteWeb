@extends('layouts.app')

@section('title', 'Expédier la commande — Back-office')

@section('content')
<div class="container" style="padding:72px 56px 96px; max-width:520px;">
    <x-admin-header active="orders" />

    <div class="serif" style="font-weight:900; font-size:28px; margin-bottom:20px;">Expédier la commande {{ $order->ref }}</div>

    @if ($order->is_gift)
        <div style="font-size:14px; font-weight:600; color:var(--purple); line-height:1.6; padding:16px 20px; background:#6B4E9E12; border:1px solid #6B4E9E40; margin-bottom:24px;">
            🎁 Commande « Pour offrir » — pensez à coller un autocollant cache-prix sur le livre avant de l'emballer.
        </div>
    @endif

    <p style="font-size:14px; color:var(--gray-700); line-height:1.7; margin-bottom:24px;">
        Saisissez le numéro de suivi Mondial Relay de ce colis. La commande passera au statut
        « Expédiée » et un e-mail sera envoyé à {{ $order->user->name }} ({{ $order->user->email }})
        avec ce numéro de suivi.
    </p>

    <form method="POST" action="{{ route('admin.orders.expedier', $order) }}" style="display:flex; flex-direction:column; gap:16px;">
        @csrf
        @error('tracking_number')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input name="tracking_number" value="{{ old('tracking_number', $order->tracking_number) }}" class="field" placeholder="Numéro de suivi Mondial Relay" required autofocus>
        @if ($order->label_url)
            <div style="font-size:13px;">
                <a href="{{ $order->label_url }}" target="_blank" class="link" style="color:var(--orange); font-weight:600;">Voir l'étiquette générée ↓</a>
            </div>
        @endif
        <div style="display:flex; align-items:center; gap:16px;">
            <button type="submit" class="btn btn-primary">Expédier et envoyer l'e-mail</button>
            <a href="{{ route('admin.orders.index') }}" class="link" style="font-size:13px; color:var(--gray-600);">Annuler</a>
        </div>
    </form>
</div>
@endsection
