@extends('layouts.app')

@section('title', 'Valider mon téléphone — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:480px; display:flex; flex-direction:column; gap:22px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Espace client</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Valider mon téléphone</div>
    <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">
        Un code à 6 chiffres vient de vous être envoyé par SMS au <strong>{{ $phone }}</strong>.
        Saisissez-le ci-dessous pour valider ce numéro — indispensable pour une livraison à
        domicile, le transporteur l'exigeant pour vous prévenir.
    </div>

    @if (session('status'))
        <div class="alert alert-success">{{ session('status') }}</div>
    @endif
    @if (session('error') || $error)
        <div class="alert">{{ session('error') ?? $error }}</div>
    @endif

    <form method="POST" action="{{ route('compte.telephone.verifier') }}" style="display:flex; flex-direction:column; gap:16px;">
        @csrf
        @error('code')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="text" inputmode="numeric" pattern="[0-9]{6}" maxlength="6" name="code" placeholder="Code à 6 chiffres" class="field" required autofocus>
        <button type="submit" class="btn btn-primary">Valider</button>
    </form>

    <form method="POST" action="{{ route('compte.telephone.renvoyer') }}">
        @csrf
        <button type="submit" class="link" style="font-size:13px; color:var(--gray-600); background:none; border:none; cursor:pointer;">Je n'ai rien reçu — renvoyer un code</button>
    </form>

    <a href="{{ route('compte', ['tab' => 'profil']) }}" class="link" style="font-size:13px; color:var(--gray-600);">← Retour au profil</a>
</div>
@endsection
