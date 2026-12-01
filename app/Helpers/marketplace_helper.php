<?php

function marketplace_rupiah(string|int $amount): string
{
    return 'Rp ' . strrev(implode('.', str_split(strrev((string) $amount), 3)));
}

function marketplace_photo(?string $path): ?string
{
    if ($path === null) {
        return null;
    }
    if (preg_match('#\Ahttps?://#i', $path) && filter_var($path, FILTER_VALIDATE_URL)) {
        return $path;
    }
    $relative = ltrim($path, '/');

    return preg_match('#\Auploads/products/[a-z0-9_.-]+\.(jpe?g|png|webp)\z#i', $relative) ? base_url($relative) : null;
}
