@component('mail::message')
# Statistiques du {{ $date->translatedFormat('d F Y') }}

## Connexions ({{ $loginLogs->count() }})

@if ($loginLogs->isNotEmpty())
@component('mail::table')
| Client | Heure |
| :- | :-: |
@foreach ($loginLogs as $loginLog)
| {{ $loginLog->user->name ?? '—' }} | {{ $loginLog->logged_at->translatedFormat('H:i') }} |
@endforeach
@endcomponent
@else
Aucune connexion ce jour-là.
@endif

## Comptes clients créés ({{ $nouveauxComptes->count() }})

@if ($nouveauxComptes->isNotEmpty())
@component('mail::table')
| Nom | Email |
| :- | :- |
@foreach ($nouveauxComptes as $compte)
| {{ $compte->name }} | {{ $compte->email }} |
@endforeach
@endcomponent
@else
Aucun nouveau compte ce jour-là.
@endif

## Commandes sur le site ({{ $commandesSite->count() }})

@if ($commandesSite->isNotEmpty())
@component('mail::table')
| Référence | Client | Total |
| :- | :- | -: |
@foreach ($commandesSite as $commande)
| {{ $commande->ref }} | {{ $commande->user->name ?? '—' }} | {{ eur($commande->total) }} |
@endforeach
@endcomponent
@else
Aucune commande sur le site ce jour-là.
@endif

## Commandes hors site payées ({{ $commandesHorsSitePayees->count() }})

@if ($commandesHorsSitePayees->isNotEmpty())
@component('mail::table')
| Référence | Destinataire | Total |
| :- | :- | -: |
@foreach ($commandesHorsSitePayees as $commande)
| {{ $commande->ref }} | {{ $commande->recipientName() }} | {{ eur($commande->total) }} |
@endforeach
@endcomponent
@else
Aucune commande hors site payée ce jour-là.
@endif

## Commandes hors site offertes ({{ $commandesHorsSiteOffertes->count() }})

@if ($commandesHorsSiteOffertes->isNotEmpty())
@component('mail::table')
| Référence | Destinataire |
| :- | :- |
@foreach ($commandesHorsSiteOffertes as $commande)
| {{ $commande->ref }} | {{ $commande->recipientName() }} |
@endforeach
@endcomponent
@else
Aucune commande hors site offerte ce jour-là.
@endif

## Commentaires ({{ $commentaires->count() }})

@if ($commentaires->isNotEmpty())
@component('mail::table')
| Auteur | Article | Commentaire |
| :- | :- | :- |
@foreach ($commentaires as $commentaire)
| {{ $commentaire->user->name ?? '—' }} | {{ $commentaire->post->title ?? '—' }} | {{ \Illuminate\Support\Str::limit($commentaire->body, 120) }} |
@endforeach
@endcomponent
@else
Aucun commentaire ce jour-là.
@endif

---

Déclenché depuis : {{ $origin ?: 'non renseigné' }}

Les Éditions du Sapeur
@endcomponent
