<?php

namespace App\Libraries;

use Config\Checkout;

final class MarketplaceSettings
{
    public static function checkout(): Checkout
    {
        $config = clone config(Checkout::class);
        $row = db_connect()->table('app_settings')->where('id', 1)->get()->getRowArray();
        if ($row !== null) {
            $config->deliveryFee = (int) $row['delivery_fee'];
            $config->sellerResponseMinutes = (int) $row['seller_response_minutes'];
        }

        return $config;
    }
}
