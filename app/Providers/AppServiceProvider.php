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
        // uniquement — pas celles du gestionnaire), pour la liste des 10
        // dernières connexions affichée sur la fiche client du back-office
        // (voir ClientAdminController::show()). Passer par cet évènement
        // plutôt que de logger directement dans AuthController couvre aussi
        // les reconnexions automatiques par cookie "se souvenir de moi".
        Event::listen(function (Login $event) {
            if ($event->guard !== 'web' || ! $event->user instanceof User) {
                return;
            }

            LoginLog::create([
                'user_id' => $event->user->id,
                'ip_address' => request()->ip(),
                'logged_at' => now(),
            ]);

            // On n'affiche jamais que les 10 dernières connexions : pas besoin
            // d'en conserver davantage en base.
            $keepIds = LoginLog::where('user_id', $event->user->id)
                ->latest('logged_at')
                ->take(10)
                ->pluck('id');

            LoginLog::where('user_id', $event->user->id)
                ->whereNotIn('id', $keepIds)
                ->delete();
        });
    }
}
