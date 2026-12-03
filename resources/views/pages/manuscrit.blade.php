@extends('layouts.app')

@section('title', 'Envoyer un manuscrit — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:760px; display:flex; flex-direction:column; gap:28px;">
    <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange);">Manuscrit</div>
    <div class="serif" style="font-weight:900; font-size:38px;">Envoyez-nous votre manuscrit.</div>
    <div style="font-size:15px; color:var(--gray-700); line-height:1.7;">Que votre projet soit en projet, en cours d'écriture, en relecture ou terminé, parlez-nous-en.</div>

    <form method="POST" action="{{ route('manuscrit.store') }}" enctype="multipart/form-data" style="display:flex; flex-direction:column; gap:18px; margin-top:16px;">
        @csrf
        @error('title')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="text" name="name" value="{{ auth()->user()->name }}" placeholder="Votre nom" class="field" readonly>
        <input type="email" name="email" value="{{ auth()->user()->email }}" placeholder="Votre email" class="field" readonly>

        @error('title')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <input type="text" name="title" value="{{ old('title') }}" placeholder="Titre de votre manuscrit" class="field" required>

        @error('status')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <select name="status" class="field">
            <option value="en_projet" @selected(old('status') === 'en_projet')>En projet</option>
            <option value="en_ecriture" @selected(old('status', 'en_ecriture') === 'en_ecriture')>En écriture</option>
            <option value="en_relecture" @selected(old('status') === 'en_relecture')>En relecture</option>
            <option value="finalise" @selected(old('status') === 'finalise')>Finalisé</option>
        </select>

        @error('message')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
        <textarea name="message" rows="6" placeholder="Dites-nous en un peu plus sur votre projet" class="field">{{ old('message') }}</textarea>

        <div style="display:flex; flex-direction:column; gap:8px;">
            @error('file')<div style="color:var(--red); font-size:13px;">{{ $message }}</div>@enderror
            <label style="font-size:13px; color:var(--gray-700);">Si vous le souhaitez, vous pouvez nous transmettre votre manuscrit en l'état (PDF, 20 Mo maximum).</label>
            <input type="file" name="file" accept="application/pdf" class="field">
        </div>

        <button type="submit" class="btn btn-primary" style="align-self:flex-start;">Envoyer</button>
    </form>
</div>
@endsection
