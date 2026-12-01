<?php

namespace App\Libraries;

final class DemoIdentity
{
    public const BUYER = '62800000000000000001';
    public const MELATI = '62800000000000000002';
    public const KENANGA = '62800000000000000003';
    public const CEMARA = '62800000000000000004';
    public const QUICK_ADMIN = '62800000000000000005';
    public const QUICK_USER = '62800000000000000006';
    public const QUICK_PASSWORD = 'DapurDemo!2026';

    public static function quickLoginNumber(string $number): bool
    {
        return in_array($number, [self::QUICK_ADMIN, self::QUICK_USER], true);
    }

    public static function quickLoginAllowed(?string $address): bool
    {
        return ENVIRONMENT === 'development' && in_array($address, ['127.0.0.1', '::1'], true);
    }

    public static function reserved(string $number): bool
    {
        return self::quickLoginNumber($number)
            || in_array($number, [self::BUYER, self::MELATI, self::KENANGA, self::CEMARA], true);
    }
}
