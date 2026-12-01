<?php

namespace App\Libraries;

final class AccountCredentials
{
    public static function number(mixed $input): ?string
    {
        if (! is_string($input) || strlen($input) > 60) {
            return null;
        }
        $number = str_replace([' ', '-', '(', ')'], '', trim($input));
        if (str_starts_with($number, '+62')) {
            $number = substr($number, 1);
        } elseif (str_starts_with($number, '08')) {
            $number = '62' . substr($number, 1);
        }

        return preg_match('/\A628[0-9]{1,17}\z/', $number) ? $number : null;
    }

    public static function validPassword(mixed $password): bool
    {
        return is_string($password) && strlen($password) <= 72 && mb_check_encoding($password, 'UTF-8')
            && mb_strlen($password) >= 8 && ! str_contains($password, "\0");
    }
}
