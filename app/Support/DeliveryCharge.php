<?php

namespace App\Support;

use Illuminate\Support\Facades\Session;

/**
 * Flat, per-order delivery charge based on the delivery zone.
 * Inside Dhaka: 60 BDT, Outside Dhaka: 120 BDT.
 */
class DeliveryCharge
{
    public const INSIDE_DHAKA = 'inside_dhaka';
    public const OUTSIDE_DHAKA = 'outside_dhaka';

    public const SESSION_KEY = 'delivery_zone';

    public static function zones(): array
    {
        return [
            self::INSIDE_DHAKA => ['label' => 'Inside Dhaka', 'charge' => 60],
            self::OUTSIDE_DHAKA => ['label' => 'Outside Dhaka', 'charge' => 120],
        ];
    }

    public static function isValidZone(?string $zone): bool
    {
        return $zone !== null && array_key_exists($zone, self::zones());
    }

    /** Currently selected zone (stored in session), defaults to Inside Dhaka. */
    public static function currentZone(): string
    {
        $zone = Session::get(self::SESSION_KEY);
        return self::isValidZone($zone) ? $zone : self::INSIDE_DHAKA;
    }

    public static function setZone(string $zone): void
    {
        if (self::isValidZone($zone)) {
            Session::put(self::SESSION_KEY, $zone);
        }
    }

    /** Delivery charge for a zone; 0 when the cart is empty. */
    public static function charge(?string $zone = null, bool $cartHasItems = true): float
    {
        if (!$cartHasItems) {
            return 0.0;
        }
        $zone = self::isValidZone($zone) ? $zone : self::currentZone();
        return (float) self::zones()[$zone]['charge'];
    }
}
