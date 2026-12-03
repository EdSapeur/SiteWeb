# Les Éditions du Sapeur — site

Application Laravel : catalogue, panier, tunnel de commande, espace client et
back-office gestionnaire pour la maison d'édition. Implémentation du design
validé dans `../chats/chat1.md` (voir aussi `../docs/`).

## Développement local

Prérequis : PHP 8.3+, Composer.

```sh
composer install
cp .env.example .env   # si .env n'existe pas déjà
php artisan key:generate
touch database/database.sqlite   # SQLite en local, voir plus bas pour MySQL
php artisan migrate --seed
php artisan storage:link
php artisan serve
```

Le seeder par défaut (`php artisan db:seed`) crée les 12 romans du catalogue
et le compte gestionnaire, à partir de `ADMIN_EMAIL` / `ADMIN_PASSWORD` dans
`.env` (aucun mot de passe n'est stocké dans le code). Pour ajouter des avis
de démonstration en local : `php artisan db:seed --class=DemoDataSeeder`
(ne jamais lancer ce seeder en production, il crée des avis fictifs).

## Déploiement (IONOS)

1. Base de données MySQL : dans `.env`, décommenter et renseigner le bloc
   `# --- IONOS deployment (MySQL) ---` (`DB_CONNECTION=mysql`, host, port,
   base, utilisateur, mot de passe fournis par IONOS).
2. `APP_ENV=production`, `APP_DEBUG=false`, `APP_URL` avec le vrai domaine.
3. `composer install --no-dev --optimize-autoloader`
4. `php artisan migrate --force`
5. `php artisan db:seed --force` (romans + compte gestionnaire uniquement —
   ne pas lancer `DemoDataSeeder` en production).
6. `php artisan storage:link`
7. `php artisan config:cache && php artisan route:cache && php artisan view:cache`
8. Le document root du vhost doit pointer sur `public/`.
9. Configurer l'envoi d'e-mails réel (`MAIL_MAILER`, etc.) — par défaut
   `MAIL_MAILER=log` n'envoie rien, les mails sont juste écrits dans les logs.

## Paiement

Le tunnel de commande fonctionne de bout en bout (livraison, choix du mode
de paiement, récapitulatif, création de la commande, facture PDF) mais
**aucun prestataire de paiement réel n'est branché** : le paiement carte est
actuellement un choix déclaratif, pas un encaissement réel. Quand vous aurez
choisi un prestataire (Stripe, etc.), le point d'intégration est
`App\Http\Controllers\CheckoutController::placeOrder()`.

## Compte gestionnaire (back-office)

Accessible via « Espace gestionnaire » en pied de page (`/admin/connexion`),
avec un guard d'authentification dédié (table `admins`, distincte des
comptes clients). Un seul compte existe pour l'instant — celui défini par
`ADMIN_EMAIL` / `ADMIN_PASSWORD`.

## Mentions légales

Le SIRET et l'hébergeur affichés sur `/mentions-legales` sont marqués
« à compléter » en attendant l'immatriculation — pensez à les mettre à jour
dans `resources/views/pages/mentions.blade.php` une fois disponibles.
