# scripts/ — tâches planifiées (cron)

Ce dossier contient les scripts destinés à être appelés régulièrement par
une tâche planifiée (cron) chez l'hébergeur, pour des actions qui ne sont
déclenchées par aucune visite sur le site (envoi de newsletter, e-mails
d'anniversaire, etc.).

Il est en dehors de `public/`, donc **pas accessible par un navigateur** —
seul quelque chose qui exécute le fichier PHP directement (un cron via
PHP CLI) peut le lancer.

## Comment ça marche

Chaque script commence par `require __DIR__.'/_bootstrap.php';`, ce qui
charge l'application Laravel complète (base de données, e-mail,
configuration). La logique elle-même n'est pas écrite dans le script :
elle vit dans une commande Artisan (dossier `app/Console/Commands/`), et
le script se contente de l'appeler. Cela permet de tester et de relancer
la même action à la main pendant le développement avec
`php artisan nom:de-la-commande`, en plus de l'appel automatique par cron.

## Scripts disponibles

- **`anniversaires.php`** — envoie un e-mail de vœux d'anniversaire à
  chaque client dont la date de naissance (renseignée dans « Mon compte »)
  tombe aujourd'hui. Appelle la commande `birthdays:send`. À prévoir en
  cron quotidien (une fois par jour suffit).

*(La newsletter n'a pas encore de script ici : il manque encore un moyen
de rédiger son contenu avant de pouvoir l'envoyer. On l'ajoutera quand ce
sera décidé.)*

## Configurer le cron chez IONOS

Dans l'espace client IONOS : **Hébergement > votre offre > Tâches
planifiées (Cron Jobs)**, puis créer une nouvelle tâche :
- Commande : `php /chemin/absolu/vers/votresite/scripts/anniversaires.php`
  (le chemin absolu exact est visible dans l'espace client IONOS, à côté
  de vos fichiers FTP — généralement quelque chose comme
  `/kunden/homepages/.../httpdocs/scripts/anniversaires.php`).
- Fréquence : une fois par jour (par exemple 7h du matin).

Pour un nouveau script, dupliquez ce principe : une commande Artisan dans
`app/Console/Commands/`, un petit fichier ici qui l'appelle, une tâche
planifiée qui pointe vers ce fichier.
