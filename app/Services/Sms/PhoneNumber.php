<?php

namespace App\Services\Sms;

/**
 * Reformate un numéro de téléphone français brut ("0601020304" ou
 * "+33601020304") au format attendu par Brevo (indicatif pays sans le
 * "+" : "33601020304").
 */
class PhoneNumber
{
    public static function toBrevoRecipient(string $raw): string
    {
        $digits = preg_replace('/\D/', '', $raw);

        if (str_starts_with($raw, '+')) {
            return $digits;
        }

        return '33'.ltrim($digits, '0');
    }
}
