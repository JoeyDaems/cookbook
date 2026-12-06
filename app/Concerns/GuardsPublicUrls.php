<?php

namespace App\Concerns;

use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\UriResolver;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;

/**
 * Guards server-side fetches of user-supplied links (recipe pages, their
 * photos) so they only reach the public internet, never this server's network.
 */
trait GuardsPublicUrls
{
    private const MAX_REDIRECTS = 3;

    /**
     * GET a user-supplied link. Redirects are followed by hand so every hop is
     * checked, and each request is pinned to the address that was checked, so
     * the host can't resolve somewhere else in between (DNS rebinding).
     *
     * Returns null when a hop isn't public or the request can't be made.
     */
    protected function getPublicUrl(string $url): ?Response
    {
        for ($hop = 0; $hop <= self::MAX_REDIRECTS; $hop++) {
            $pin = $this->publicPin($url);

            if ($pin === false) {
                return null;
            }

            try {
                $response = Http::timeout(10)
                    ->withHeaders(['User-Agent' => 'Mozilla/5.0 (compatible; CookbookImporter/1.0)'])
                    ->withoutRedirecting()
                    ->withOptions($pin === null ? [] : ['curl' => [CURLOPT_RESOLVE => [$pin]]])
                    ->get($url);
            } catch (ConnectionException) {
                return null;
            }

            if (! $response->redirect()) {
                return $response;
            }

            $location = $response->header('Location');

            if ($location === '') {
                return null;
            }

            $url = (string) UriResolver::resolve(new Uri($url), new Uri($location));
        }

        return null;
    }

    /**
     * The curl "host:port:address" pin for a public link, null when the host
     * is already a public IP (nothing to resolve), or false when the link
     * isn't http(s) or the host resolves to a private or reserved address.
     */
    private function publicPin(string $url): string|false|null
    {
        $parts = parse_url($url);
        $scheme = strtolower($parts['scheme'] ?? '');
        $host = trim($parts['host'] ?? '', '[]');

        if (! in_array($scheme, ['http', 'https'], true) || $host === '') {
            return false;
        }

        if (filter_var($host, FILTER_VALIDATE_IP) !== false) {
            return $this->isPublicAddress($host) ? null : false;
        }

        // IPv4 only: the request is pinned to the checked address, so whatever
        // the host's IPv6 records say is never used.
        $addresses = gethostbynamel($host) ?: [];

        if ($addresses === [] || array_filter($addresses, fn (string $address): bool => ! $this->isPublicAddress($address)) !== []) {
            return false;
        }

        $port = $parts['port'] ?? ($scheme === 'https' ? 443 : 80);

        return "{$host}:{$port}:{$addresses[0]}";
    }

    private function isPublicAddress(string $address): bool
    {
        return filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) !== false;
    }
}
