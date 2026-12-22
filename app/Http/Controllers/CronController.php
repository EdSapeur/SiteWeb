<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Str;

/**
 * Endpoints for the automated tasks (birthday e-mails today, others later)
 * that need to run on a schedule, called by a cron job from the hosting
 * panel. On IONOS shared "Webhosting" plans there's no SSH/CLI access, so
 * a cron job can only "call a URL" over HTTPS — not execute a PHP script
 * directly — hence a plain controller route rather than a CLI script.
 * Guarded by CRON_TOKEN, the same pattern as INSTALL_TOKEN, so this can
 * safely be left in place with the URL kept secret.
 */
class CronController extends Controller
{
    public function birthdays(string $token, Request $request)
    {
        $this->checkToken($token);

        Artisan::call('birthdays:send', ['--origin' => $this->describeOrigin($request)]);

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }

    public function nouveautes(string $token, Request $request)
    {
        $this->checkToken($token);

        Artisan::call('nouveautes:send', ['--origin' => $this->describeOrigin($request)]);

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }

    public function adminTasks(string $token, Request $request)
    {
        $this->checkToken($token);

        Artisan::call('admin:taches', ['--origin' => $this->describeOrigin($request)]);

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }

    public function dailyStats(string $token, Request $request)
    {
        $this->checkToken($token);

        Artisan::call('stats:quotidien', ['--origin' => $this->describeOrigin($request)]);

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }

    /**
     * Ponctuel, pas un cron quotidien : à visiter une seule fois après la
     * mise à jour ayant introduit le code OFF/CB/ESP/AUT dans les
     * références hors site, pour l'ajouter aussi aux commandes déjà
     * créées avant. Sans danger à relancer par erreur (idempotent — voir
     * AddPaymentCodeToOffsiteOrderRefs) ; peut rester en place
     * indéfiniment, comme les autres routes de ce contrôleur.
     */
    public function migrateOffsiteRefs(string $token, Request $request)
    {
        $this->checkToken($token);

        Artisan::call('offsite-orders:ajouter-code-refs', ['--origin' => $this->describeOrigin($request)]);

        return response(Artisan::output(), 200)->header('Content-Type', 'text/plain');
    }

    protected function checkToken(string $token): void
    {
        $expected = config('app.cron_token');

        abort_if(! $expected || ! hash_equals((string) $expected, $token), 404);
    }

    /**
     * IP + User-Agent de l'appelant HTTP — sert à distinguer, dans le mail
     * de bilan, si l'appel vient du cron IONOS, d'EasyCron, d'un navigateur
     * (test manuel), etc., pour diagnostiquer d'éventuels doublons d'envoi
     * (deux crons actifs en même temps, par exemple).
     */
    protected function describeOrigin(Request $request): string
    {
        return sprintf('%s — %s', $request->ip(), Str::limit((string) $request->userAgent(), 100, ''));
    }
}
