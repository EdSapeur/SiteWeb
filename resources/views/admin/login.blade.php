@extends('layouts.app')

@section('title', 'Back-office — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:72px 56px 96px;">
    <div style="max-width:400px; margin:40px auto; display:flex; flex-direction:column; gap:16px;">
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Accès réservé</div>
        <div class="serif" style="font-weight:900; font-size:32px; margin-bottom:10px;">Back-office</div>
        @error('email')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <form method="POST" action="{{ route('admin.login.attempt') }}" style="display:flex; flex-direction:column; gap:16px;">
            @csrf
            <input type="email" name="email" placeholder="Identifiant gestionnaire" class="field" required>
            <input type="password" name="password" placeholder="Mot de passe" class="field" required>
            <button type="submit" class="btn btn-primary" style="margin-top:8px;">Entrer</button>
        </form>
    </div>
</div>
@endsection
