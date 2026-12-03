<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Remplace PayPal par PayPlug comme moyen de paiement en ligne par
 * carte : nouveau statut "en_attente_paiement" (commande créée, en
 * attente de la confirmation du paiement par carte — le client peut
 * avoir fermé l'onglet avant la redirection de retour, d'où aussi une
 * notification serveur à serveur, voir CheckoutController::payplugNotifier())
 * et nouvelle méthode de paiement "payplug". L'ancienne valeur "paypal"
 * reste dans les deux listes ENUM pour ne jamais invalider les
 * commandes déjà enregistrées avec ce moyen de paiement — voir
 * 2026_09_04_080000 pour pourquoi le driver doit être vérifié avec
 * "mysql" ET "mariadb".
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->string('payplug_payment_id')->nullable()->after('paypal_capture_id');
        });

        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee','retournee','en_attente_cheque','en_attente_paiement') NOT NULL DEFAULT 'en_attente'");
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place','paypal','cheque','payplug') NOT NULL DEFAULT 'sur_place'");
        }
    }

    public function down(): void
    {
        if (in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb'], true)) {
            DB::statement("UPDATE orders SET status = 'annulee' WHERE status = 'en_attente_paiement'");
            DB::statement("UPDATE orders SET payment_method = 'sur_place' WHERE payment_method = 'payplug'");
            DB::statement("ALTER TABLE orders MODIFY status ENUM('en_attente','payee','expediee','livree','annulee','terminee','retournee','en_attente_cheque') NOT NULL DEFAULT 'en_attente'");
            DB::statement("ALTER TABLE orders MODIFY payment_method ENUM('cb','sur_place','paypal','cheque') NOT NULL DEFAULT 'sur_place'");
        }

        Schema::table('orders', function (Blueprint $table) {
            $table->dropColumn('payplug_payment_id');
        });
    }
};
