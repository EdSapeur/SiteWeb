@extends('layouts.app')

@section('title', 'Confirmez votre adresse — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:640px; display:flex; flex-direction:column; gap:22px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Espace client</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Confirmez votre e-mail</div>
    <div style="font-size:16px; line-height:1.8; color:var(--gray-700);">
        Un e-mail de confirmation vous a été envoyé à <strong>{{ auth()->user()->email }}</strong>. Cliquez sur le
        lien qu'il contient pour activer votre compte — c'est nécessaire avant de pouvoir passer commande.
    </div>

    <form method="POST" action="{{ route('verification.send') }}">
        @csrf
        <button type="submit" class="btn btn-primary">Renvoyer l'e-mail de confirmation</button>
    </form>

    <a href="{{ route('compte') }}" class="link" style="font-size:13px; color:var(--gray-600);">← Retour à mon compte</a>
</div>
@endsection
