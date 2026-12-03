@component('mail::message')
# Merci pour votre commande, {{ $order->user->name }} !

Votre commande **{{ $order->ref }}** a bien été enregistrée. Vous trouverez votre facture en pièce jointe de cet e-mail.

@component('mail::table')
| Article | Qté | Total |
| :- | :-: | -: |
@foreach ($order->items as $item)
| {{ $item->title }} | {{ $item->qty }} | {{ eur($item->line_total) }} |
@endforeach
| Sous-total | | {{ eur($order->subtotal) }} |
| Livraison | | {{ $order->shipping_cost > 0 ? eur($order->shipping_cost) : 'Offerte' }} |
@if ($order->promo_code_id && $order->discount > 0)
| Code Promo {{ $order->promoCode->code }} {{ rtrim(rtrim(number_format($order->promoCode->percent_off, 2), '0'), '.') }}% | | -{{ eur($order->discount) }} |
@endif
| **Total TTC** | | **{{ eur($order->total) }}** |
@endcomponent

@if ($order->shipping_method === 'retrait')
@php
    $rendezVousLien = 'mailto:livraison@leseditionsdusapeur.fr?subject='.rawurlencode('Rendez-vous retrait - Commande '.$order->ref);
@endphp
Vous avez choisi le retrait sur place, à Lure. Merci de nous contacter par e-mail à [livraison@leseditionsdusapeur.fr]({{ $rendezVousLien }}) — en conservant la référence **{{ $order->ref }}** dans l'objet du message, déjà pré-remplie si vous cliquez sur ce lien — afin que nous puissions fixer un rendez-vous.
@elseif ($order->shipping_method === 'domicile')
Livraison à domicile : {{ $order->first_name }} {{ $order->last_name }} — {{ $order->address }}, {{ $order->postal_code }} {{ $order->city }}
@else
Point relais : {{ $order->relay_name }} — {{ $order->address }}, {{ $order->postal_code }} {{ $order->city }}
@endif

@if ($order->payment_method === 'cheque')
**Règlement par chèque**

Merci de libeller votre chèque du **montant total de la commande, frais de livraison inclus, soit {{ eur($order->total) }}**, à l'ordre de « Les Éditions du Sapeur », à envoyer à l'adresse suivante :

**Les Éditions du Sapeur — 41 rue Jean Jaurès — 70200 Lure**

Votre commande sera mise en livraison dès réception et encaissement du chèque. Passé un délai d'un mois sans réception, elle sera automatiquement annulée.
@endif

@if ($order->usesSendCloud())
Vous recevrez un second e-mail à l'expédition de votre commande, accompagné du numéro de suivi.
@endif

@component('mail::button', ['url' => route('compte', ['tab' => 'commandes'])])
Voir ma commande
@endcomponent

Merci de votre confiance,<br>
Les Éditions du Sapeur
@endcomponent
