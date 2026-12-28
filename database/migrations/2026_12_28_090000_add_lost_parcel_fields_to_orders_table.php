<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Suite à un colis Mondial Relay porté disparu après expédition : permet
 * de créer une commande de remplacement rattachée à la commande d'origine
 * (replaces_order_id), et d'enregistrer une éventuelle indemnisation du
 * transporteur sur la commande d'origine elle-même — voir
 * Order::canReportLostParcel()/canRecordCompensation().
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->foreignId('replaces_order_id')->nullable()->after('id')->constrained('orders')->nullOnDelete();
            $table->decimal('compensation_amount', 8, 2)->nullable()->after('sap_awarded_at');
            $table->date('compensation_received_at')->nullable()->after('compensation_amount');
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $table->dropConstrainedForeignId('replaces_order_id');
            $table->dropColumn(['compensation_amount', 'compensation_received_at']);
        });
    }
};
