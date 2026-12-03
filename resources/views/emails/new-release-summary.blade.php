@component('mail::message')
# Bilan de l'alerte Nouveauté

@if ($post)
Article : **{{ $post->title }}**

{{ $recap->count() }} client(s) concerné(s) — {{ $emailsSent }} e-mail(s) envoyé(s).

@if ($recap->isNotEmpty())
@component('mail::table')
| Nom | Email | Téléphone | E-mail |
| :- | :- | :- | :-: |
@foreach ($recap as $entry)
| {{ $entry['user']->name }} | {{ $entry['user']->email }} | {{ $entry['user']->phone ?: '—' }} | {{ $entry['emailSent'] ? 'Oui' : 'Non' }} |
@endforeach
@endcomponent
@else
Aucun client inscrit aux alertes Nouveautés.
@endif
@else
Aucune nouveauté à annoncer aujourd'hui.
@endif

---

Déclenché depuis : {{ $origin ?: 'non renseigné' }}

Les Éditions du Sapeur
@endcomponent
