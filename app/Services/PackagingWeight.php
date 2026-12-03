<?php

namespace App\Services;

/**
 * Poids fixe de l'emballage (carton) à ajouter au poids cumulé des
 * livres pour obtenir le poids réel de l'envoi — utilisé à la fois pour
 * calculer le tarif de livraison (Cart::shippingCost(), via
 * totalWeightGrams()) et pour le poids transmis à SendCloud
 * (SendCloudClient::buildOrderPayload()), afin que les deux restent
 * cohérents entre eux. Un envoi de plus de 2 livres nécessite un carton
 * plus grand, donc plus lourd lui-même.
 */
class PackagingWeight
{
    protected const TIERS = [
        2 => 70,
        5 => 100,
    ];

    protected const OVER_TOP_TIER = 200;

    public static function forQty(int $qty): int
    {
        foreach (self::TIERS as $maxQty => $grams) {
            if ($qty <= $maxQty) {
                return $grams;
            }
        }

        return self::OVER_TOP_TIER;
    }

    public static function add(int $booksWeightGrams, int $qty): int
    {
        return $booksWeightGrams + self::forQty($qty);
    }
}
