# Déploiement sur IONOS Webhosting (mutualisé, FTP uniquement)

Ce guide suppose : pas d'accès SSH, PHP 8.3 (ou 8.2+) disponible côté IONOS,
une base MySQL, et un accès FTP/SFTP (FileZilla ou équivalent).

## 1. Créer la base de données MySQL

Dans **MyIONOS > Bases de données** : créez une base MySQL et notez les
5 informations affichées (hôte, nom de la base, utilisateur, mot de passe,
port — en général 3306).

## 2. Choisir la version PHP

Dans **MyIONOS > votre package d'hébergement > Configurer PHP** (ou
équivalent) : sélectionnez PHP 8.3 si disponible, sinon 8.2 minimum.

## 3. Préparer le `.env`

Renommez `.env.ionos` (fourni à la racine du paquet) en `.env`, puis
remplacez :
- `APP_URL` par votre vrai domaine (`https://...`)
- `DB_HOST`, `DB_DATABASE`, `DB_USERNAME`, `DB_PASSWORD` par les valeurs
  IONOS de l'étape 1
- `ADMIN_PASSWORD` par un mot de passe fort (c'est le mot de passe du
  back-office `/admin`)
- Gardez `INSTALL_TOKEN` tel quel pour l'instant (il sert à l'étape 6) —
  c'est une longue chaîne aléatoire déjà générée, pas besoin d'y toucher,
  sauf si vous préférez en générer une autre.

`APP_KEY` est déjà rempli (généré à l'avance) — ne le changez pas.

## 4. Où uploader les fichiers

Le point d'entrée du site doit être le dossier `public/` de ce paquet, pas
sa racine (`app/`, `vendor/`, `.env` ne doivent jamais être accessibles par
le web).

**Méthode recommandée** — dans **MyIONOS > Domaines & SSL > votre domaine**,
cherchez l'option pour assigner le domaine à un dossier spécifique de votre
espace web (parfois appelée « assigner un dossier » / « racine du
document »). Uploadez tout le contenu de ce paquet (ce dossier `project/`
renommé comme vous voulez, par exemple `sapeur-app`) n'importe où dans
votre espace FTP, puis assignez votre domaine à `sapeur-app/public`.

**Si cette option n'existe pas sur votre formule** (dossier web imposé,
souvent nommé par IONOS type dossier du domaine) : uploadez tout le paquet
dans un dossier *à côté* de ce dossier web imposé (pas dedans), puis copiez
le **contenu** de `public/` (fichiers `index.php`, `.htaccess`, `css/`,
`images/`, `favicon.ico`, `robots.txt`) directement dans le dossier web
imposé. Éditez ensuite les deux lignes de l'`index.php` que vous venez de
copier :
```php
require __DIR__.'/../vendor/autoload.php';
...
$app = require_once __DIR__.'/../bootstrap/app.php';
```
en remplaçant `..` par le chemin relatif réel vers le dossier où vous avez
mis le reste de l'application (ex. `../sapeur-app` si ce dossier est un
frère du dossier web imposé).

## 5. Permissions

Via votre client FTP (clic droit > permissions/CHMOD), donnez les droits
d'écriture (775, ou 777 si 775 ne suffit pas) à `storage/` et
`bootstrap/cache/`, récursivement.

## 6. Lancer l'installation (une seule fois)

Une fois tout uploadé, visitez dans votre navigateur :
```
https://votredomaine.fr/installer/<la valeur d'INSTALL_TOKEN dans votre .env>
```
Cela crée les tables et le catalogue de 12 romans, et affiche un message de
confirmation. Une seconde visite affichera juste « déjà installé » sans
rien refaire — sans danger.

**Ensuite**, par sécurité, ouvrez le `.env` par FTP et videz ou supprimez la
ligne `INSTALL_TOKEN=...` (ré-uploadez le fichier). Cela désactive
définitivement la page d'installation.

## 7. Vérifier

- `https://votredomaine.fr/` doit afficher la page d'accueil
- `https://votredomaine.fr/admin/connexion` doit afficher le formulaire du
  back-office (identifiants : `ADMIN_EMAIL` / `ADMIN_PASSWORD` de votre
  `.env`)

## 8. Notes

- Les images de couverture des romans (à uploader depuis le back-office
  `/admin/romans`) sont servies directement par l'application, sans lien
  symbolique — donc pas de blocage si votre hébergement ne supporte pas les
  liens symboliques.
- Aucun prestataire de paiement réel n'est branché : voir `README.md` pour
  ce point.
- Pour configurer un vrai envoi d'e-mails (au lieu de `MAIL_MAILER=log`,
  qui n'envoie rien), utilisez les identifiants SMTP fournis par IONOS pour
  votre domaine et mettez à jour les variables `MAIL_*` du `.env`.
