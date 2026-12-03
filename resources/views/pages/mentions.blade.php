@extends('layouts.app')

@section('title', 'Mentions légales — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:800px; display:flex; flex-direction:column; gap:32px;">
    <div>
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Informations légales</div>
        <div class="serif" style="font-weight:900; font-size:42px;">Mentions légales</div>
    </div>

    <x-legal-section title="Éditeur du site">
        Les Éditions du Sapeur, société par actions simplifiée unipersonnelle (SASU) au capital de 10 000 €.<br>
        Siège social : 41 rue Jean Jaurès, 70200 Lure.<br>
        SIREN : 109 540 757 — SIRET : 109 540 757 00019 — RCS Vesoul.<br>
        Numéro de TVA intracommunautaire : FR57109540757.<br>
        Directeur de la publication : Emeric Salmon.
    </x-legal-section>

    <x-legal-section title="Hébergement">
        Le Site Web est hébergé sur les serveurs de IONOS CLOUD.<br>
        IONOS CLOUD<br>
        Elgendorfer Str. 57<br>
        56410 Montabaur<br>
        Allemagne<br>
        Tél. : 0970 808 911
    </x-legal-section>

    <x-legal-section title="Propriété intellectuelle">
        L'ensemble des contenus du site — textes, visuels de couverture, extraits d'ouvrages, logo et identité graphique — est protégé par le droit d'auteur. Toute reproduction, même partielle, est soumise à autorisation écrite préalable.
    </x-legal-section>

    <x-legal-section title="Contact">
        Pour toute question relative au site ou à son contenu, vous pouvez nous écrire depuis le formulaire de contact ou directement à l'adresse <a href="mailto:contact@leseditionsdusapeur.fr" class="link" style="color:var(--orange); font-weight:600;">contact@leseditionsdusapeur.fr</a>.
    </x-legal-section>
</div>
@endsection
