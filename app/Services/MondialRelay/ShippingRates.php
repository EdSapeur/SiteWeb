<?php

namespace App\Services\MondialRelay;

/**
 * Weight-tier price grid for Mondial Relay, as given by the site owner —
 * wired into Cart::shippingCost() for both "mondial" (point relais/casier)
 * and "domicile" (livraison à domicile).
 *
 * Tiers are treated as inclusive of their upper bound (exactly 250g uses
 * the 0-250g rate, not the 250-500g one) — that's the standard reading of
 * a "jusqu'à Xg" carrier grid, but double-check it against Mondial
 * Relay's own wording before this goes live.
 */
class ShippingRates
{
    protected const HOME_DELIVERY = [
        250 => 4.80,
        500 => 6.70,
        1000 => 8.40,
    ];

    protected const HOME_DELIVERY_OVER_1KG = 10.00;

    protected const RELAY_OR_LOCKER = [
        250 => 3.80,
        500 => 3.80,
        1000 => 4.20,
    ];

    protected const RELAY_OR_LOCKER_OVER_1KG = 5.50;

    public static function homeDelivery(int $weightGrams): float
    {
        return self::priceFor($weightGrams, self::HOME_DELIVERY, self::HOME_DELIVERY_OVER_1KG);
    }

    public static function relayOrLocker(int $weightGrams): float
    {
        return self::priceFor($weightGrams, self::RELAY_OR_LOCKER, self::RELAY_OR_LOCKER_OVER_1KG);
    }

    protected static function priceFor(int $weightGrams, array $tiers, float $overLimit): float
    {
        foreach ($tiers as $maxGrams => $price) {
            if ($weightGrams <= $maxGrams) {
                return $price;
            }
        }

        return $overLimit;
    }
}
