<?php

namespace App\Console\Commands;

use App\Mail\BirthdayMail;
use App\Mail\BirthdaySummaryMail;
use App\Models\PromoCode;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Mail;

/**
 * Meant to be run once a day — for every customer whose birthday is
 * today, creates a 30-day 5% promo code (regardless of marketing
 * consent — it's a gift, not a newsletter), then also sends a birthday
 * e-mail per opt-in checkbox ("Recevoir nos offres promotionnelles" —
 * par e-mail). Ne gère plus l'envoi par SMS (retiré — géré différemment
 * désormais, voir la case "Par SMS" toujours présente sur le profil
 * client, dont la préférence reste enregistrée pour un usage futur).
 * Triggered by a hosting-panel cron job calling GET
 * /cron/{CRON_TOKEN}/anniversaires (see CronController) rather than this
 * command directly: IONOS shared "Webhosting" plans have no SSH/CLI
 * access, so cron there can only "call a URL", not run `php artisan`.
 */
class SendBirthdayEmails extends Command
{
    protected $signature = 'birthdays:send {--origin= : IP + user-agent de l\'appelant HTTP, transmis par CronController}';

    protected $description = "Crée un code promo cadeau et envoie un e-mail d'anniversaire aux clients dont c'est la date de naissance aujourd'hui";

    protected const PROMO_VALID_DAYS = 30;

    public function handle(): int
    {
        $today = now();

        $users = User::whereNotNull('birth_date')
            ->whereMonth('birth_date', $today->month)
            ->whereDay('birth_date', $today->day)
            ->get();

        $emailsSent = 0;
        $recap = new Collection;

        foreach ($users as $user) {
            $promoCode = PromoCode::create([
                'code' => PromoCode::generateUniqueCode('A'),
                'percent_off' => PromoCode::MAX_PERCENT_OFF,
                'valid_from' => $today->copy()->startOfDay(),
                'valid_until' => $today->copy()->addDays(self::PROMO_VALID_DAYS)->endOfDay(),
                'user_id' => $user->id,
            ]);

            $emailSent = false;

            if ($user->promo_email_opt_in) {
                Mail::to($user->email)->send(new BirthdayMail($user, $promoCode));
                $emailsSent++;
                $emailSent = true;
            }

            $recap->push([
                'user' => $user,
                'promoCode' => $promoCode,
                'emailSent' => $emailSent,
            ]);
        }

        Mail::send(new BirthdaySummaryMail($recap, $emailsSent, $this->option('origin')));

        $this->info("{$users->count()} code(s) promo cadeau créé(s), {$emailsSent} e-mail(s) d'anniversaire envoyé(s).");

        return self::SUCCESS;
    }
}
