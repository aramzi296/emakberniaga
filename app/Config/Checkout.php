<?php

namespace Config;

use CodeIgniter\Config\BaseConfig;

class Checkout extends BaseConfig
{
    public int $deliveryFee = 3000;
    public int $sellerResponseMinutes = 10;
}
