@component('mail::message')
# Votre commande {{ $order->ref }} est en route !

Bonne nouvelle {{ $order->user->name }}, votre commande vient d'être expédiée via Mondial Relay.

Numéro de suivi : **{{ $order->tracking_number }}**

Vous pouvez suivre l'acheminement de votre colis sur [mondialrelay.fr](https://www.mondialrelay.fr) en renseignant ce numéro.

@component('mail::button', ['url' => route('compte', ['tab' => 'commandes'])])
Voir ma commande
@endcomponent

Merci de votre confiance,<br>
Les Éditions du Sapeur
@endcomponent
