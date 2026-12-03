<?php
declare(strict_types=1);

namespace App\Models;

use App\Services\Database;

final class Coupon
{
    /**
     * Valide un code promo et calcule la remise.
     * @return array{valid:bool,message:string,discount:float,coupon:?array}
     */
    public static function evaluate(?string $code, float $subtotal): array
    {
        $code = strtoupper(trim((string) $code));
        if ($code === '') {
            return ['valid' => false, 'message' => '', 'discount' => 0.0, 'coupon' => null];
        }

        $coupon = Database::fetch('SELECT * FROM coupons WHERE code = ?', [$code]);
        if (!$coupon || !(int) $coupon['is_active']) {
            return ['valid' => false, 'message' => 'Ce code promotionnel est inconnu ou désactivé.', 'discount' => 0.0, 'coupon' => null];
        }
        $now = date('Y-m-d H:i:s');
        if ($coupon['starts_at'] && $now < $coupon['starts_at']) {
            return ['valid' => false, 'message' => 'Ce code n\'est pas encore actif.', 'discount' => 0.0, 'coupon' => null];
        }
        if ($coupon['ends_at'] && $now > $coupon['ends_at']) {
            return ['valid' => false, 'message' => 'Ce code promotionnel a expiré.', 'discount' => 0.0, 'coupon' => null];
        }
        if ($coupon['max_uses'] !== null && (int) $coupon['used_count'] >= (int) $coupon['max_uses']) {
            return ['valid' => false, 'message' => 'Ce code a atteint sa limite d\'utilisation.', 'discount' => 0.0, 'coupon' => null];
        }
        if ($subtotal < (float) $coupon['min_order_amount']) {
            return ['valid' => false,
                'message' => 'Ce code exige un panier minimum de ' . money((float) $coupon['min_order_amount']) . '.',
                'discount' => 0.0, 'coupon' => null];
        }

        $discount = $coupon['type'] === 'percent'
            ? $subtotal * ((float) $coupon['value'] / 100)
            : (float) $coupon['value'];
        $discount = round(min($discount, $subtotal), 2);

        return ['valid' => true, 'message' => 'Code appliqué : -' . money($discount), 'discount' => $discount, 'coupon' => $coupon];
    }

    public static function consume(string $code): void
    {
        Database::query('UPDATE coupons SET used_count = used_count + 1 WHERE code = ?', [strtoupper($code)]);
    }
}
