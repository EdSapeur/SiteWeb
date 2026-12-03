@component('mail::message')
# Commande {{ $order->ref }} annulée

Bonjour {{ $order->user->name }},

Votre commande **{{ $order->ref }}** du {{ $order->created_at->translatedFormat('d F Y') }}, soit il y a {{ $order->created_at->diffInDays(now()) }} jours, a été annulée : nous n'avons pas reçu votre chèque de règlement dans le délai d'un mois.

Si vous souhaitez malgré tout obtenir ces romans, n'hésitez pas à repasser commande sur notre site.

Merci de votre compréhension,<br>
Les Éditions du Sapeur
@endcomponent
