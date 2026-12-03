@component('mail::message')
# Nouveauté sur le blog

Bonjour {{ $user->name }},

Un nouvel article vient d'être publié sur le blog des Éditions du Sapeur :

## [{{ $post->title }}]({{ route('blog.show', $post) }})

{!! $post->content !!}

@component('mail::button', ['url' => route('blog.show', $post)])
Lire l'article
@endcomponent

Belle lecture,<br>
Les Éditions du Sapeur

<small>Vous recevez cet email car vous êtes inscrits aux alertes Nouveautés. Si vous ne souhaitez plus recevoir de message de ce type, modifiez vos paramètres sur notre site depuis <a href="{{ route('compte') }}">Mon compte</a>.</small>
@endcomponent
