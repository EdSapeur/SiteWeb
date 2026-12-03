<?php

namespace App\Console\Commands;

use App\Mail\NewReleaseMail;
use App\Mail\NewReleaseSummaryMail;
use App\Models\BlogPost;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Meant to be run once a day — for every blog post marked "Nouveautés"
 * (and already published), sends an e-mail with the article's content
 * and photo to every customer opted into the "alertes Nouveautés"
 * preference (par e-mail), then unchecks "Nouveautés" on the post so
 * it isn't announced again the next day. Ne gère plus l'envoi par SMS
 * (retiré — géré différemment désormais, voir la case "Par SMS" toujours
 * présente sur le profil client, dont la préférence reste enregistrée
 * pour un usage futur). Triggered by a hosting-panel cron job calling
 * GET /cron/{CRON_TOKEN}/nouveautes (see CronController) rather than
 * this command directly — same reasoning as SendBirthdayEmails: IONOS
 * shared "Webhosting" plans have no SSH/CLI access.
 */
class SendNewReleaseAlerts extends Command
{
    protected $signature = 'nouveautes:send {--origin= : IP + user-agent de l\'appelant HTTP, transmis par CronController}';

    protected $description = "Envoie un e-mail d'alerte Nouveauté pour chaque article du blog coché \"Nouveautés\" et déjà publié, puis décoche la case";

    public function handle(): int
    {
        $posts = BlogPost::pendingNewReleaseAlert()->get();

        if ($posts->isEmpty()) {
            Mail::send(new NewReleaseSummaryMail(null, new Collection, 0, $this->option('origin')));
        } else {
            foreach ($posts as $post) {
                $this->sendAlertsFor($post);
            }
        }

        $this->info("{$posts->count()} nouveauté(s) traitée(s).");

        return self::SUCCESS;
    }

    protected function sendAlertsFor(BlogPost $post): void
    {
        $recipients = User::where('new_releases_email_opt_in', true)->get();

        $emailsSent = 0;
        $recap = new Collection;

        foreach ($recipients as $user) {
            Mail::to($user->email)->send(new NewReleaseMail($user, $post));
            $emailsSent++;

            $recap->push(['user' => $user, 'emailSent' => true]);
        }

        Mail::send(new NewReleaseSummaryMail($post, $recap, $emailsSent, $this->option('origin')));

        $post->update(['is_new_release' => false]);
    }
}
