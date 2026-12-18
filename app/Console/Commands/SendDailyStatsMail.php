<?php

namespace App\Console\Commands;

use App\Mail\DailyStatsMail;
use App\Models\BlogComment;
use App\Models\LoginLog;
use App\Models\OffsiteOrder;
use App\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

/**
 * Meant to be run once a day (early morning, see CronController) — envoie
 * à ne_pas_repondre@leseditionsdusapeur.fr un bilan statistique de la
 * veille (connexions, nouveaux comptes, commandes site/hors site,
 * commentaires). "La veille" est toujours calculée par rapport à
 * aujourd'hui (now()->subDay()), jamais par rapport à l'heure exacte
 * d'exécution : relancer la commande plusieurs fois le même jour produit
 * donc toujours le même résultat (à condition que les données
 * sous-jacentes n'aient pas changé entre-temps). Triggered by a
 * hosting-panel cron job calling GET /cron/{CRON_TOKEN}/statistiques
 * (see CronController) rather than this command directly — same
 * reasoning as SendBirthdayEmails/SendNewReleaseAlerts : IONOS shared
 * "Webhosting" plans have no SSH/CLI access.
 */
class SendDailyStatsMail extends Command
{
    protected $signature = 'stats:quotidien {--origin= : IP + user-agent de l\'appelant HTTP, transmis par CronController}';

    protected $description = "Envoie par e-mail le bilan statistique de la veille (connexions, comptes, commandes, commentaires)";

    public function handle(): int
    {
        $hier = now()->subDay();

        $loginLogs = LoginLog::with('user')->whereDate('logged_at', $hier)->orderBy('logged_at')->get();

        $nouveauxComptes = User::whereDate('created_at', $hier)->orderBy('created_at')->get();

        $commandesSite = Order::with('user')->whereDate('created_at', $hier)->orderBy('created_at')->get();

        // "date" (et non "created_at") : c'est la date de la vente/du don
        // elle-même, telle que saisie par l'éditeur, pas celle de sa
        // saisie dans le back-office (voir App\Models\OffsiteOrder).
        $commandesHorsSite = OffsiteOrder::whereDate('date', $hier)->orderBy('created_at')->get();
        $commandesHorsSitePayees = $commandesHorsSite->where('nature', 'payee')->values();
        $commandesHorsSiteOffertes = $commandesHorsSite->where('nature', 'offerte')->values();

        $commentaires = BlogComment::with(['user', 'post'])->whereDate('created_at', $hier)->orderBy('created_at')->get();

        Mail::send(new DailyStatsMail(
            $hier,
            $loginLogs,
            $nouveauxComptes,
            $commandesSite,
            $commandesHorsSitePayees,
            $commandesHorsSiteOffertes,
            $commentaires,
            $this->option('origin'),
        ));

        $this->info("Statistiques du {$hier->format('d/m/Y')} envoyées.");

        return self::SUCCESS;
    }
}
