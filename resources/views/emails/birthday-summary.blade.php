@component('mail::message')
# Récapitulatif des anniversaires du {{ now()->translatedFormat('d F Y') }}

{{ $recap->count() }} client(s) fêtaient leur anniversaire aujourd'hui — {{ $emailsSent }} e-mail(s) envoyé(s).

@if ($recap->isNotEmpty())
@component('mail::table')
| Nom | Email | Téléphone | Code promo | E-mail |
| :- | :- | :- | :- | :-: |
@foreach ($recap as $entry)
| {{ $entry['user']->name }} | {{ $entry['user']->email }} | {{ $entry['user']->phone ?: '—' }} | {{ $entry['promoCode']->code }} | {{ $entry['emailSent'] ? 'Oui' : 'Non' }} |
@endforeach
@endcomponent
@else
Aucun client n'avait son anniversaire aujourd'hui.
@endif

---

Déclenché depuis : {{ $origin ?: 'non renseigné' }}

Les Éditions du Sapeur
@endcomponent
