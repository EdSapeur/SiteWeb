@component('mail::message')
# Retour de votre commande {{ $order->ref }}

Bonjour {{ $order->user->name }},

Nous avons bien pris en compte le retour de votre commande **{{ $order->ref }}**.

Afin de procéder à votre remboursement, merci de nous transmettre un moyen de
remboursement — par exemple un RIB — en répondant directement à cet e-mail.

Merci de votre patience,<br>
Les Éditions du Sapeur
@endcomponent
