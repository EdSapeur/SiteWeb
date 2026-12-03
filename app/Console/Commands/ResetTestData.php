<?php

namespace App\Console\Commands;

use App\Models\Address;
use App\Models\ContactMessage;
use App\Models\Manuscript;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\PromoCode;
use App\Models\Review;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Vide les données générées pendant les phases de test (commandes, comptes
 * clients, adresses, avis, messages de contact, manuscrits, codes promo)
 * avant le lancement officiel — le catalogue (livres) et le compte
 * gestionnaire ne sont jamais touchés. Fait pour être relancé autant de
 * fois que nécessaire, à chaque nouvelle campagne de test.
 *
 * --keep-users garde les comptes clients (utile si des proches se sont
 * déjà créé un compte avant le lancement officiel et ne doivent pas avoir
 * à le refaire) — tout le reste (commandes, adresses, avis, manuscrits,
 * messages de contact, codes promo) est quand même supprimé.
 */
class ResetTestData extends Command
{
    protected $signature = 'app:reset-test-data {--force : Ne pas demander confirmation} {--keep-users : Conserver les comptes clients}';

    protected $description = 'Supprime les commandes, avis, messages de contact, manuscrits et codes promo de test (et les comptes clients, sauf --keep-users) — conserve le catalogue et le compte gestionnaire';

    public function handle(): int
    {
        $keepUsers = $this->option('keep-users');

        $confirmMessage = $keepUsers
            ? 'Supprimer toutes les commandes, adresses, avis, messages de contact, manuscrits et codes promo (comptes clients conservés) ?'
            : 'Supprimer toutes les commandes, tous les comptes clients, avis, messages de contact, manuscrits et codes promo ?';

        if (! $this->option('force') && ! $this->confirm($confirmMessage)) {
            $this->info('Annulé.');

            return self::SUCCESS;
        }

        $counts = DB::transaction(function () use ($keepUsers) {
            $manuscripts = Manuscript::all();

            foreach ($manuscripts as $manuscript) {
                if ($manuscript->file_path) {
                    Storage::disk('public')->delete($manuscript->file_path);
                }
            }

            $counts = [
                'orders' => Order::count(),
                'items' => OrderItem::count(),
                'addresses' => Address::count(),
                'manuscripts' => $manuscripts->count(),
                'reviews' => Review::count(),
                'messages' => ContactMessage::count(),
                'promoCodes' => PromoCode::count(),
                'users' => $keepUsers ? 0 : User::count(),
            ];

            OrderItem::query()->delete();
            Order::query()->delete();
            Address::query()->delete();
            Manuscript::query()->delete();
            Review::query()->delete();
            ContactMessage::query()->delete();
            PromoCode::query()->delete();

            if ($keepUsers) {
                // Les commandes disparaissent mais pas les comptes : sans
                // remise à zéro, un solde de SAP resterait affiché sans plus
                // aucune commande pour le justifier.
                User::query()->update(['sap_balance' => 0]);
            } else {
                User::query()->delete();
            }

            return $counts;
        });

        $this->info('Données de test supprimées :');
        $this->line("- {$counts['orders']} commande(s) et {$counts['items']} ligne(s) de commande");

        if ($keepUsers) {
            $this->line('- comptes clients conservés');
        } else {
            $this->line("- {$counts['users']} compte(s) client");
        }

        $this->line("- {$counts['addresses']} adresse(s)");
        $this->line("- {$counts['manuscripts']} manuscrit(s) (fichiers inclus)");
        $this->line("- {$counts['reviews']} avis");
        $this->line("- {$counts['messages']} message(s) de contact");
        $this->line("- {$counts['promoCodes']} code(s) promo");
        $this->info('Catalogue et compte gestionnaire conservés.');

        return self::SUCCESS;
    }
}
