<?php

namespace App\Libraries;

final class CartSession
{
    public static function current(): array
    {
        return session()->get('cart') ?? ['items' => [], 'revision' => null];
    }

    public static function store(array $items): void
    {
        if ($items === []) {
            session()->remove('cart');
        } else {
            session()->set('cart', ['items' => $items, 'revision' => bin2hex(random_bytes(16))]);
        }
        session()->remove('cart_replacement');
    }
}
