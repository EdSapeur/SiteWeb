<?php

namespace App\Console\Commands;

use App\Models\OffsiteOrder;
use Illuminate\Console\Command;

/**
 * Commande PONCTUELLE (pas un cron quotidien, contrairement aux autres
 * commandes de ce dossier) : ajoute le code OFF/CB/ESP/AUT à la référence
 * des commandes hors site créées avant l'introduction de
 * OffsiteOrder::generateRef($nature, $paymentMethod) — voir ce dernier
 * pour le détail du format. Idempotente : ne touche qu'aux références
 * encore sous l'ancien format ("HS-AAAA-NNNN", sans code), donc aucun
 * risque à la relancer plusieurs fois par erreur — les références déjà
 * migrées (ou créées directement sous le nouveau format) sont ignorées.
 * Triggered by visiting GET /cron/{CRON_TOKEN}/migrer-refs-hors-site
 * (see CronController) — IONOS shared "Webhosting" plans have no
 * SSH/CLI access, donc pas moyen de lancer "php artisan" directement.
 */
class AddPaymentCodeToOffsiteOrderRefs extends Command
{
    protected $signature = 'offsite-orders:ajouter-code-refs {--origin= : IP + user-agent de l\'appelant HTTP, transmis par CronController}';

    protected $description = "Ajoute le code OFF/CB/ESP/AUT aux références des commandes hors site créées avant l'introduction de ce code";

    public function handle(): int
    {
        $count = 0;

        foreach (OffsiteOrder::all() as $order) {
            if (! preg_match('/^HS-(\d{4})-(\d{4})$/', $order->ref, $matches)) {
                continue;
            }

            [, $year, $number] = $matches;
            $code = OffsiteOrder::refCode($order->nature, $order->payment_method);
            $newRef = "HS-{$code}-{$year}-{$number}";

            $this->line("{$order->ref} → {$newRef}");
            $order->update(['ref' => $newRef]);
            $count++;
        }

        $this->info("{$count} référence(s) mise(s) à jour.");

        return self::SUCCESS;
    }
}
