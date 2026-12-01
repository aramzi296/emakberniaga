<?php

namespace App\Libraries;

use DateTimeImmutable;
use DomainException;

final class OrderWorkflow
{
    public const STATUS = [
        'PENDING' => 'Menunggu Penjual',
        'SCHEDULED' => 'Dijadwalkan',
        'PREPARING' => 'Disiapkan',
        'READY_FOR_PICKUP' => 'Siap Diambil',
        'DELIVERING' => 'Sedang Diantar',
        'COMPLETED' => 'Selesai',
        'CANCELLED' => 'Dibatalkan',
    ];

    public const REASONS = [
        'ADMIN_CANCELLED' => 'Dibatalkan admin',
        'SELLER_REJECTED' => 'Ditolak penjual',
        'BUYER_CANCELLED' => 'Dibatalkan pembeli',
        'EXPIRED' => 'Tenggat respons penjual terlewati',
    ];

    public const SELLER_ACTIONS = ['terima', 'tolak', 'siapkan', 'serahkan', 'selesai'];
    public const ACTIVE = ['SCHEDULED', 'PREPARING', 'READY_FOR_PICKUP', 'DELIVERING'];

    public static function deadlineReached(string $deadline, DateTimeImmutable $now): bool
    {
        return new DateTimeImmutable($deadline) <= $now;
    }

    public static function actions(array $order, bool $seller, DateTimeImmutable $now): array
    {
        if ($order['status'] === 'PENDING' && self::deadlineReached($order['effective_due_at'], $now)) {
            return [];
        }

        return array_intersect_key(self::transitions($order),
            array_flip($seller ? self::SELLER_ACTIONS : ['batal']));
    }

    public static function next(array $order, string $action, DateTimeImmutable $now): ?array
    {
        $expired = $order['status'] === 'PENDING' && self::deadlineReached($order['effective_due_at'], $now);
        if ($action === 'expire') {
            return $expired ? ['status' => 'CANCELLED', 'reason' => 'EXPIRED'] : null;
        }

        $step = self::transitions($order)[$action] ?? null;
        if ($step === null) {
            throw new DomainException('Status pesanan sudah berubah atau aksi ini tidak tersedia.', 409);
        }

        return $expired
            ? ['status' => 'CANCELLED', 'reason' => 'EXPIRED']
            : ['status' => $step['status'], 'reason' => $step['reason']];
    }

    private static function transitions(array $order): array
    {
        $pickup = $order['delivery_method'] === 'PICKUP';

        return match ($order['status']) {
            'PENDING' => [
                'terima' => ['label' => 'Terima pesanan',
                    'status' => $order['order_type'] === 'PRE_ORDER' ? 'SCHEDULED' : 'PREPARING', 'reason' => null],
                'tolak' => ['label' => 'Tolak pesanan', 'status' => 'CANCELLED', 'reason' => 'SELLER_REJECTED'],
                'batal' => ['label' => 'Batalkan pesanan', 'status' => 'CANCELLED', 'reason' => 'BUYER_CANCELLED'],
            ],
            'SCHEDULED' => ['siapkan' => ['label' => 'Mulai siapkan', 'status' => 'PREPARING', 'reason' => null]],
            'PREPARING' => ['serahkan' => [
                'label' => $pickup ? 'Tandai siap diambil' : 'Mulai antar',
                'status' => $pickup ? 'READY_FOR_PICKUP' : 'DELIVERING', 'reason' => null,
            ]],
            'READY_FOR_PICKUP', 'DELIVERING' => [
                'selesai' => ['label' => 'Tandai selesai', 'status' => 'COMPLETED', 'reason' => null],
            ],
            default => [],
        };
    }
}
