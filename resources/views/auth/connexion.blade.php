@extends('layouts.app')

@section('title', 'Votre compte — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:960px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Espace client</div>
    <div class="serif" style="font-weight:900; font-size:42px; margin-bottom:56px;">Votre compte</div>

    <div style="display:grid; grid-template-columns:1fr 1fr; gap:56px;" class="grid-2">
        <form method="POST" action="{{ route('login.attempt') }}" style="display:flex; flex-direction:column; gap:16px;">
            @csrf
            <div class="serif" style="font-weight:700; font-size:22px; margin-bottom:6px;">Se connecter</div>
            @error('email', 'login')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <input type="email" name="email" placeholder="Email" class="field" required>
            <input type="password" name="password" placeholder="Mot de passe" class="field" required>
            <a href="{{ route('password.request') }}" class="link" style="font-size:12px; color:var(--gray-600);">Mot de passe oublié ?</a>
            <button type="submit" class="btn btn-primary" style="margin-top:8px;">Connexion</button>
        </form>

        <form method="POST" action="{{ route('register') }}" style="display:flex; flex-direction:column; gap:16px; padding-left:56px; border-left:1px solid var(--line);">
            @csrf
            <div class="serif" style="font-weight:700; font-size:22px; margin-bottom:6px;">Créer un compte</div>
            @error('email', 'register')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <div style="display:grid; grid-template-columns:1fr 1fr; gap:14px;">
                <input name="first_name" placeholder="Prénom" class="field" required>
                <input name="last_name" placeholder="Nom" class="field" required>
            </div>
            <input type="email" name="email" placeholder="Email" class="field" required>
            <input type="password" name="password" placeholder="Mot de passe" class="field" required>
            <label style="display:flex; align-items:flex-start; gap:10px; font-size:12px; color:var(--gray-600); line-height:1.6;">
                <input type="checkbox" name="newsletter_opt_in" value="1" style="margin-top:3px;">
                <span>Je souhaite être informé des nouveautés et sorties à venir.</span>
            </label>
            <button type="submit" class="btn btn-outline" style="margin-top:4px;">Créer mon compte</button>
        </form>
    </div>
</div>
@endsection
