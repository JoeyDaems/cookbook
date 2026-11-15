<?php

namespace App\Concerns;

/**
 * Guards server-side fetches of user-supplied links (recipe pages, their
 * photos) so they only reach the public internet, never this server's network.
 */
trait GuardsPublicUrls
{
    protected function isPublicUrl(string $url): bool
    {
        $scheme = parse_url($url, PHP_URL_SCHEME);
        $host = parse_url($url, PHP_URL_HOST);

        if (! in_array($scheme, ['http', 'https'], true) || ! is_string($host) || $host === 'localhost') {
            return false;
        }

        $address = gethostbyname($host);

        // An unresolvable host is left for the request itself to fail.
        return filter_var($address, FILTER_VALIDATE_IP) === false
            || filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
