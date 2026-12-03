<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{--
        Si une ressource de la page (ex. une image d'article de blog collée
        en http:// depuis un autre site, ou un cache resté coincé sur une
        ancienne version) pointe par erreur vers une URL non sécurisée,
        demande au navigateur de la recharger automatiquement en https://
        plutôt que d'afficher un avertissement "connexion non sécurisée" au
        visiteur — constaté en usage réel (avertissement "mixed content"
        sur certains réseaux, résolu une fois en vidant le cache, mais qui
        pourrait se reproduire).
    --}}
    <meta http-equiv="Content-Security-Policy" content="upgrade-insecure-requests">
    <title>@yield('title', "Les Éditions du Sapeur")</title>
    <meta name="description" content="Les Éditions du Sapeur — maison d'édition indépendante. Des histoires qui laissent une trace.">
    {{--
        Balises Open Graph/Twitter par page (ex. titre/image d'un article de
        blog) : Facebook et LinkedIn ignorent les paramètres d'URL type
        "texte à partager" et vont eux-mêmes lire ces balises sur la page
        cible pour composer l'aperçu — c'est le seul moyen fiable d'y faire
        apparaître le titre. Vide par défaut (pages sans contenu à partager).
    --}}
    @yield('meta')
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="icon" type="image/png" href="{{ asset('favicon-32x32.png') }}" sizes="32x32">
    <link rel="apple-touch-icon" href="{{ asset('apple-touch-icon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@400;600;700;900&family=Public+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    {{--
        Le "?v=" force le navigateur à retélécharger ce fichier CSS dès
        qu'il change sur le serveur (sinon un navigateur peut en garder une
        version en cache indéfiniment, puisque cette URL ne change jamais
        autrement — constaté en usage réel : une mise à jour de style
        restait invisible tant que le visiteur ne rechargeait pas la page
        en forçant le cache, ex. Ctrl+Maj+R).
    --}}
    <link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ @filemtime(public_path('css/app.css')) ?: 1 }}">
</head>
<body>
    <div style="min-height:100vh; display:flex; flex-direction:column;">
        @include('components.nav')

        <div style="flex:1;">
            @if (session('status'))
                <div class="container" style="padding-top:24px;">
                    <div class="alert alert-success">{{ session('status') }}</div>
                </div>
            @endif
            @if (session('error'))
                <div class="container" style="padding-top:24px;">
                    <div class="alert">{{ session('error') }}</div>
                </div>
            @endif
            @yield('content')
        </div>

        @include('components.footer')
    </div>
</body>
</html>
