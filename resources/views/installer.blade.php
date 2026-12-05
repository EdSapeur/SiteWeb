<!DOCTYPE html>
<html lang="fr">
<head>
<meta charset="utf-8">
<title>Installation — Les Éditions du Sapeur</title>
<style>
    body { font-family: Georgia, serif; background: #F5F2EB; color: #111111; max-width: 700px; margin: 60px auto; padding: 0 24px; line-height: 1.6; }
    pre { background: #11111108; padding: 16px; overflow-x: auto; font-size: 13px; white-space: pre-wrap; }
    .ok { color: #2E7D4F; } .err { color: #B3261E; }
    a.btn { display: inline-block; background: #111111; color: #F5F2EB; padding: 12px 24px; text-decoration: none; margin: 8px 8px 8px 0; }
    a { color: #B08A3E; }
</style>
</head>
<body>
    <h1>Installation du site</h1>

    @if ($error)
        <p class="err"><strong>Erreur pendant cette étape :</strong></p>
        <pre>{{ $error }}</pre>
        <p><a href="{{ route('installer.index', $token) }}">Retour</a></p>
    @else
        @if ($step === 'migrate')
            <p class="ok"><strong>Migrations terminées.</strong></p>
            <pre>{{ $output }}</pre>
        @elseif ($step === 'seed')
            <p class="ok"><strong>Données de départ chargées.</strong></p>
            <pre>{{ $output }}</pre>
        @elseif ($step === 'clear-caches')
            <p class="ok"><strong>Caches vidés.</strong></p>
            <pre>{{ $output }}</pre>
        @endif

        <p>Étape 1 — Créer les tables :
            @if ($migrated)
                <span class="ok">✓ fait</span>
            @else
                <a class="btn" href="{{ route('installer.migrate', $token) }}">Lancer les migrations</a>
            @endif
        </p>

        <p>Étape 2 — Charger le catalogue et le compte gestionnaire :
            @if ($seeded)
                <span class="ok">✓ fait</span>
            @elseif ($migrated)
                <a class="btn" href="{{ route('installer.seed', $token) }}">Charger les données</a>
            @else
                <span style="color:#999999;">(faites d'abord l'étape 1)</span>
            @endif
        </p>

        @if ($migrated && $seeded)
            <p class="ok"><strong>Installation terminée.</strong> Allez sur <a href="{{ route('home') }}">la page d'accueil</a> ou <a href="{{ route('admin.login') }}">le back-office</a> (identifiants : <code>ADMIN_EMAIL</code> / <code>ADMIN_PASSWORD</code> de votre <code>.env</code>).</p>
            <p>Une fois le site officiellement lancé, vous pouvez retirer <code>INSTALL_TOKEN</code> de votre <code>.env</code> pour désactiver cette page définitivement.</p>
        @endif

        <hr style="margin:32px 0; border:none; border-top:1px solid #11111120;">
        <h2 style="font-size:18px;">Après une mise à jour de fichiers par FTP</h2>
        <p>Si une page continue d'afficher l'ancien contenu après avoir remplacé un fichier (par exemple un modèle de facture) par FTP, videz les caches ci-dessous puis revérifiez.</p>
        <p><a class="btn" href="{{ route('installer.clear-caches', $token) }}">Vider les caches</a></p>
    @endif
</body>
</html>
