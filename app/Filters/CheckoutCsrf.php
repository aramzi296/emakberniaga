<?php

namespace App\Filters;

use CodeIgniter\Filters\CSRF;
use CodeIgniter\HTTP\RequestInterface;
use Config\Security;

class CheckoutCsrf extends CSRF
{
    public function before(RequestInterface $request, $arguments = null)
    {
        // A lost checkout response must be retryable with the same session token.
        $config = config(Security::class);
        $regenerate = $config->regenerate;
        $config->regenerate = false;
        try {
            return parent::before($request, $arguments);
        } finally {
            $config->regenerate = $regenerate;
        }
    }
}
