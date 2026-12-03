@component('mail::message')
# Joyeux anniversaire, {{ $user->name }} !

Toute l'équipe des Éditions du Sapeur vous souhaite un très bel anniversaire.

Pour l'occasion, jetez donc un œil à notre catalogue — peut-être y trouverez-vous votre prochaine lecture.

@component('mail::button', ['url' => route('catalogue')])
Voir le catalogue
@endcomponent

@if ($promoCode)
---

### 🎁 Un cadeau vous attend

Un code de réduction de {{ rtrim(rtrim(number_format($promoCode->percent_off, 2), '0'), '.') }} % rien que pour vous, valable jusqu'au {{ $promoCode->valid_until->translatedFormat('d F Y') }} :

## {{ $promoCode->code }}

Pour l'utiliser, cochez simplement la case dédiée au récapitulatif de votre panier, juste avant de valider votre commande.
@endif

Belle journée à vous,<br>
Les Éditions du Sapeur

<small>Vous recevez cet email car vous êtes inscrits à nos offres promotionnelles. Si vous ne souhaitez plus recevoir de message de ce type, modifiez vos paramètres sur notre site depuis <a href="{{ route('compte') }}">Mon compte</a>.</small>
@endcomponent
