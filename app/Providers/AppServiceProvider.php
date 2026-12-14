<?php

namespace App\Providers;

use App\Models\LoginLog;
use App\Models\User;
use App\Services\Sms\BrevoSmsSender;
use App\Services\Sms\SmsSender;
use Illuminate\Auth\Events\Login;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(SmsSender::class, BrevoSmsSender::class);
    }

    /**
     * Bootstrap any application services.
     *
     * Note: no need to register SendEmailVerificationNotification for the
     * Registered event here — Laravel's core EventServiceProvider already
     * wires that up automatically because User implements MustVerifyEmail.
     * Registering it again here sends the verification email twice.
     */
    public function boot(): void
    {
        // Journalise les connexions des comptes clients (guard "web"
        // uniquement — pas celles du gestionnaire), pour la page
        // "Connexions" et la liste des connexions sur la fiche client du
        // back-office (voir LoginLogAdminController, ClientAdminController
        // ::show()). Passer par cet évènement plutôt que de logger
        // directement dans AuthController couvre aussi les reconnexions
        // automatiques par cookie "se souvenir de moi". Tout l'historique
        // est conservé (plus de purge aux 10 dernières connexions,
        // désormais que ces deux pages proposent pagination et recherche
        // par période) : une ligne par connexion ne pèse presque rien.
        Event::listen(function (Login $event) {
            if ($event->guard !== 'web' || ! $event->user instanceof User) {
                return;
            }

            LoginLog::create([
                'user_id' => $event->user->id,
                'ip_address' => request()->ip(),
                'logged_at' => now(),
            ]);
        });
    }
}
