@extends('layouts.app')

@section('title', 'Mot de passe oublié — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:480px; display:flex; flex-direction:column; gap:22px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Espace client</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Mot de passe oublié</div>
    <div style="font-size:15px; line-height:1.7; color:var(--gray-700);">
        Indiquez votre adresse e-mail : si un compte lui correspond, vous recevrez un lien pour choisir un nouveau
        mot de passe.
    </div>

    <form method="POST" action="{{ route('password.email') }}" style="display:flex; flex-direction:column; gap:16px;">
        @csrf
        @error('email')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="email" name="email" value="{{ old('email') }}" placeholder="Votre email" class="field" required autofocus>
        <button type="submit" class="btn btn-primary">Envoyer le lien de réinitialisation</button>
    </form>

    <a href="{{ route('login') }}" class="link" style="font-size:13px; color:var(--gray-600);">← Retour à la connexion</a>
</div>
@endsection
