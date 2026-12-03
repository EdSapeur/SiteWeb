@extends('layouts.app')

@section('title', 'Réinitialiser le mot de passe — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:480px; display:flex; flex-direction:column; gap:22px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Espace client</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Nouveau mot de passe</div>

    <form method="POST" action="{{ route('password.update') }}" style="display:flex; flex-direction:column; gap:16px;">
        @csrf
        <input type="hidden" name="token" value="{{ $token }}">
        @error('email')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="email" name="email" value="{{ old('email', $email) }}" placeholder="Votre email" class="field" required>
        @error('password')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="password" name="password" placeholder="Nouveau mot de passe" class="field" required autofocus>
        <input type="password" name="password_confirmation" placeholder="Confirmer le mot de passe" class="field" required>
        <button type="submit" class="btn btn-primary">Réinitialiser le mot de passe</button>
    </form>
</div>
@endsection
