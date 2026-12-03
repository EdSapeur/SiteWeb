@extends('layouts.app')

@section('title', 'Contact — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:760px; display:flex; flex-direction:column; gap:28px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Contact</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Parlons-en.</div>
    <div style="font-size:15px; color:var(--gray-700); line-height:1.7;">Lure, Haute-Saône · www.leseditionsdusapeur.fr</div>

    <div style="display:flex; gap:20px; font-size:13px; font-weight:600; letter-spacing:0.06em; text-transform:uppercase;">
        <a href="https://www.facebook.com/profile.php?id=61594086507488" target="_blank" rel="noopener" class="link" style="color:var(--orange);">Facebook</a>
        <a href="https://www.instagram.com/les_editions_du_sapeur/" target="_blank" rel="noopener" class="link" style="color:var(--orange);">Instagram</a>
        <a href="https://x.com/EdSapeur" target="_blank" rel="noopener" class="link" style="color:var(--orange);">X</a>
        <a href="https://www.linkedin.com/company/les-%C3%A9ditions-du-sapeur/" target="_blank" rel="noopener" class="link" style="color:var(--orange);">LinkedIn</a>
    </div>

    <form method="POST" action="{{ route('contact.store') }}" style="display:flex; flex-direction:column; gap:18px; margin-top:16px;">
        @csrf
        @error('name')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="text" name="name" value="{{ old('name', auth()->user()->name ?? '') }}" placeholder="Votre nom" class="field" @if(auth()->check()) readonly @else required @endif>
        @error('email')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="email" name="email" value="{{ old('email', auth()->user()->email ?? '') }}" placeholder="Votre email" class="field" @if(auth()->check()) readonly @else required @endif>
        @error('message')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <textarea name="message" rows="6" placeholder="Votre message" class="field" required>{{ old('message') }}</textarea>
        <label style="display:flex; align-items:flex-start; gap:10px; font-size:13px; color:var(--gray-700); line-height:1.6;">
            <input type="checkbox" name="send_copy" value="1" style="margin-top:3px;" @checked(old('send_copy'))>
            <span>Je veux recevoir une copie de mon message.</span>
        </label>
        <button type="submit" class="btn btn-primary" style="align-self:flex-start;">Envoyer</button>
    </form>
</div>
@endsection
