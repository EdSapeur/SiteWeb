@extends('layouts.app')

@section('title', 'Politique de confidentialité — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:800px; display:flex; flex-direction:column; gap:32px;">
    <div>
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Informations légales</div>
        <div class="serif" style="font-weight:900; font-size:42px;">Politique de confidentialité</div>
    </div>

    <x-legal-section title="Données collectées">
        Les Éditions du Sapeur collectent uniquement les données nécessaires au traitement des commandes : identité, adresses de livraison et de facturation, adresse électronique. Aucune donnée bancaire n'est stockée sur le site.
    </x-legal-section>

    <x-legal-section title="Finalité et conservation">
        Ces données servent exclusivement à l'exécution des commandes, à la facturation et, avec votre accord, à l'envoi des alertes nouveautés. Elles sont conservées le temps légal des obligations comptables, puis supprimées.
    </x-legal-section>

    <x-legal-section title="Vos droits">
        Conformément au Règlement général sur la protection des données, vous disposez d'un droit d'accès, de rectification, d'effacement et de portabilité de vos données. Ces droits s'exercent depuis votre compte client ou par le formulaire de contact.
    </x-legal-section>

    <x-legal-section title="Cookies">
        Le site n'utilise que les cookies strictement nécessaires à son fonctionnement — session et panier. Tout dépôt de cookie de mesure d'audience est soumis à votre consentement préalable, recueilli conformément aux recommandations de la CNIL.
    </x-legal-section>

    <x-legal-section title="Hébergement">
        Les données sont hébergées au sein de l'Union européenne, en cohérence avec les exigences du RGPD.
    </x-legal-section>
</div>
@endsection
