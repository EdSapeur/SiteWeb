@extends('layouts.app')

@section('title', 'Conditions générales de vente — Les Éditions du Sapeur')

@section('content')
<div class="container" style="padding:80px 56px 96px; max-width:800px; display:flex; flex-direction:column; gap:32px;">
    <div>
        <div style="font-size:12px; font-weight:700; letter-spacing:0.12em; text-transform:uppercase; color:var(--orange); margin-bottom:14px;">Informations légales</div>
        <div class="serif" style="font-weight:900; font-size:42px;">Conditions générales de vente</div>
    </div>

    <x-legal-section title="1. Objet">
        Les présentes conditions régissent la vente en ligne des ouvrages publiés par Les Éditions du Sapeur aux acheteurs particuliers. Toute commande passée sur le site vaut acceptation sans réserve des présentes conditions.
    </x-legal-section>

    <x-legal-section title="2. Prix">
        Les prix sont indiqués en euros toutes taxes comprises. Conformément à la loi du 10 août 1981 sur le prix unique du livre, le prix pratiqué ne peut s'écarter de plus de 5 % du prix fixé par l'éditeur. Les frais de port sont indiqués avant validation de la commande.
    </x-legal-section>

    <x-legal-section title="3. Commande et paiement">
        La commande est confirmée par email dès validation du paiement. Le règlement s'effectue par carte bancaire via un prestataire de paiement certifié, conforme au protocole 3D Secure. Aucune donnée bancaire n'est conservée par Les Éditions du Sapeur. Le retrait sur place à Lure, avec règlement en direct, est également proposé.<br><br>
        Le règlement par chèque est également accepté. Dans ce cas, la commande n'est expédiée (ou mise à disposition) qu'à réception et encaissement du chèque. Passé un délai d'un mois sans réception du chèque, la commande est automatiquement annulée.
    </x-legal-section>

    <x-legal-section title="4. Livraison">
        Les commandes sont expédiées par Mondial Relay ou remises en main propre lors d'une livraison en personne sur Lure, selon le mode choisi. Les frais de port sont offerts à partir de 50 € d'achat. Un email d'expédition, accompagné du numéro de suivi lorsqu'il est disponible, est envoyé au départ du colis.
    </x-legal-section>

    <x-legal-section title="5. Droit de rétractation">
        L'acheteur dispose d'un délai de quatorze jours à compter de la réception de sa commande pour exercer son droit de rétractation, sans avoir à motiver sa décision. Les ouvrages doivent être retournés dans leur état d'origine. Les frais de retour restent à la charge de l'acheteur.
    </x-legal-section>

    <x-legal-section title="6. Précommandes">
        Les ouvrages annoncés et non encore parus peuvent faire l'objet d'une précommande. Le débit intervient à l'expédition. La date de parution indiquée est prévisionnelle et peut être ajustée ; l'acheteur en est informé par email.
    </x-legal-section>
</div>
@endsection
