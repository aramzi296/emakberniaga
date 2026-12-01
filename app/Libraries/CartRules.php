<?php

namespace App\Libraries;

use DomainException;

final class CartRules
{
    public const METHODS = ['PICKUP' => 'Ambil Sendiri', 'DELIVERY' => 'Diantar'];
    public const MAX_LINES = 30;
    public const MAX_QUANTITY = 2147483647;

    public static function group(array $line): array
    {
        return [(string) $line['shop_id'], $line['batch_type'] === 'PRE_ORDER' ? 'PRE_ORDER' : 'READY',
            $line['handoff_starts_at'], $line['handoff_ends_at']];
    }

    public static function compatible(array $lines): bool
    {
        $first = reset($lines);
        foreach ($lines as $line) {
            if (self::group($line) !== self::group($first)) {
                return false;
            }
        }

        return true;
    }

    public static function methods(array $lines): array
    {
        $methods = self::METHODS;
        foreach ($lines as $line) {
            if ($line['pickup_available'] !== 't') {
                unset($methods['PICKUP']);
            }
            if ($line['delivery_available'] !== 't') {
                unset($methods['DELIVERY']);
            }
        }

        return $methods;
    }

    public static function issue(array $line): ?string
    {
        return match (true) {
            $line['shop_open'] !== 't' => 'Lapak sedang tutup.',
            $line['in_window'] !== 't' => 'Penawaran sudah di luar masa jual.',
            $line['is_open'] !== 't' => 'Batch sedang tutup.',
            (int) $line['remaining_stock'] < $line['quantity'] => 'Stok tersisa ' . $line['remaining_stock'] . ' porsi.',
            default => null,
        };
    }

    public static function subtotal(int $price, int $quantity): int
    {
        if ($price > intdiv(PHP_INT_MAX, $quantity)) {
            throw new DomainException('Nilai pesanan terlalu besar. Kurangi jumlah porsi.');
        }

        return $price * $quantity;
    }

    public static function address(array $profile): string
    {
        return $profile['housing_complex'] . ', ' . $profile['block_address']
            . (empty($profile['rt_rw']) ? '' : ', RT/RW ' . $profile['rt_rw']);
    }

    public static function schedule(?string $start, ?string $end): string
    {
        if ($start === null) {
            return 'Jam siap akan dikonfirmasi oleh penjual.';
        }

        return BatchSchedule::display($start) . ($end === null ? '' : '–' . BatchSchedule::display($end, 'H:i')) . ' WIB';
    }
}
