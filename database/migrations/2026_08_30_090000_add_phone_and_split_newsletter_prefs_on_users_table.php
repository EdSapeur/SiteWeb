<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Replaces the single "newsletter_opt_in" checkbox with two separate
 * subscriptions (monthly newsletter, new-release alerts), each with its
 * own email/SMS channel toggle — any combination, including none.
 *
 * Existing subscribers are carried over to "alertes nouveautés par
 * e-mail", the closest match to what the old single checkbox meant
 * ("Je souhaite être informé des nouveautés et sorties à venir.").
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('phone', 30)->nullable()->after('email');
            $table->boolean('newsletter_email_opt_in')->default(false)->after('phone');
            $table->boolean('newsletter_sms_opt_in')->default(false)->after('newsletter_email_opt_in');
            $table->boolean('new_releases_email_opt_in')->default(false)->after('newsletter_sms_opt_in');
            $table->boolean('new_releases_sms_opt_in')->default(false)->after('new_releases_email_opt_in');
        });

        DB::table('users')->where('newsletter_opt_in', true)->update(['new_releases_email_opt_in' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('newsletter_opt_in');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->boolean('newsletter_opt_in')->default(false)->after('password');
        });

        DB::table('users')->where('new_releases_email_opt_in', true)->update(['newsletter_opt_in' => true]);

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'phone', 'newsletter_email_opt_in', 'newsletter_sms_opt_in',
                'new_releases_email_opt_in', 'new_releases_sms_opt_in',
            ]);
        });
    }
};
