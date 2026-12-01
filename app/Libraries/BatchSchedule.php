<?php

namespace App\Libraries;

use DateTimeImmutable;
use DateTimeZone;

final class BatchSchedule
{
    public const TYPES = [
        'DAILY_READY' => 'Siap hari ini',
        'MULTI_DAY' => 'Stok lintas hari',
        'PRE_ORDER' => 'Pre-order',
    ];

    // Used with the product_batches alias b. Shop status and stock do not change the batch window.
    public const WINDOW_SQL = "(
        (b.batch_type = 'DAILY_READY' AND b.sale_date = :saleToday:)
        OR (b.batch_type = 'MULTI_DAY' AND b.sale_date <= :saleToday:)
        OR (b.batch_type = 'PRE_ORDER' AND b.sale_date <= :saleToday:
            AND b.order_cutoff_at > :asOf: AND b.handoff_starts_at < :afterTomorrow:)
    )";

    public static function now(): DateTimeImmutable
    {
        return new DateTimeImmutable('now', new DateTimeZone('Asia/Jakarta'));
    }

    public static function bindings(DateTimeImmutable $now): array
    {
        $now = $now->setTimezone(new DateTimeZone('Asia/Jakarta'));

        return [
            'saleToday' => $now->format('Y-m-d'),
            'asOf' => $now->format('Y-m-d H:i:s.uP'),
            'afterTomorrow' => $now->modify('+2 days')->setTime(0, 0)->format(DATE_ATOM),
        ];
    }

    public static function parse(string $value): ?DateTimeImmutable
    {
        if (! preg_match('/\A[0-9]{4}-[0-9]{2}-[0-9]{2}T[0-9]{2}:[0-9]{2}\z/', $value)) {
            return null;
        }
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\TH:i', $value, new DateTimeZone('Asia/Jakarta'));

        return $date !== false && $date->format('Y-m-d\TH:i') === $value ? $date : null;
    }

    public static function display(string $timestamp, string $format = 'd/m/Y H:i'): string
    {
        return (new DateTimeImmutable($timestamp))->setTimezone(new DateTimeZone('Asia/Jakarta'))->format($format);
    }

    public static function methods(array $offer): string
    {
        return match (true) {
            $offer['pickup_available'] === 't' && $offer['delivery_available'] === 't' => 'Ambil sendiri atau diantar',
            $offer['pickup_available'] === 't' => 'Ambil sendiri',
            default => 'Diantar',
        };
    }
}
