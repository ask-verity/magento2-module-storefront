<?php
/**
 * Copyright (c) 2026 Verity. Licensed under the MIT License.
 */
declare(strict_types=1);

namespace Verity\Storefront\Model;

/**
 * The answer to the Pixel's visitor sync call (`POST /verity/visitor/sync`): config-free
 * and pure, so the shared vectors in the Verity monorepo
 * (packages/pixel-sdk/test/fixtures/server_cookie_vectors.json, `requests`) pin it,
 * as they pin the WordPress plugin's endpoint.
 *
 * The Pixel calls after consent with `{"id", "domain"}`; the answer sets the readable
 * `_vrt_id` cookie from the store's own server. Safari deletes a cookie a script wrote
 * after 7 or 30 days without a visit, and caps one written on an ad-click landing at
 * 24 hours; a cookie set in an HTTP answer escapes both.
 *
 * - The Origin's host must equal the request's Host: a cross-site page cannot make them
 *   agree, and a store view on its own host or a www/apex mix still passes, which a
 *   comparison with the base URL would refuse.
 * - `Secure` follows the Origin's scheme, never the server's view of HTTPS behind a proxy.
 * - With a probed domain the answer also expires a host-only twin, so the Pixel never
 *   reads two `_vrt_id` cookies.
 */
class VisitorCookie
{
    /** The cookie the Pixel reads (storage.ts ID_KEY). */
    public const COOKIE = '_vrt_id';

    /** 400 days, Chrome's ceiling (storage.ts MAX_AGE_SECONDS). */
    public const MAX_AGE = 34560000;

    /** The body is `{"id": 32 hex, "domain": <= 253}`; more is not ours. */
    public const BODY_MAX_BYTES = 512;

    /** The refusals and their status codes. */
    public const STATUS = [
        'method' => 405,
        'origin' => 403,
        'body' => 400,
        'id' => 400,
        'domain' => 400,
    ];

    /**
     * The answer to one sync call. Order of the checks: method, origin, body, id, domain.
     *
     * @param string $method the request method
     * @param string|null $origin the Origin header, null when absent
     * @param string|null $host the Host header, null when absent
     * @param string $body the raw body
     * @return array{status: int, reason: string|null, cookies: array<int, array{value: string, max_age: int, domain: string|null, secure: bool}>}
     */
    public function decide(string $method, ?string $origin, ?string $host, string $body): array
    {
        if ($method !== 'POST') {
            return $this->refuse('method');
        }
        $from = $this->origin($origin);
        $own = $this->host($host);
        if ($from === null || $own === null || $from['host'] !== $own) {
            return $this->refuse('origin');
        }
        $data = strlen($body) <= self::BODY_MAX_BYTES ? json_decode($body, true) : null;
        if (!is_array($data)
            || !isset($data['id'], $data['domain'])
            || !is_string($data['id'])
            || !is_string($data['domain'])
        ) {
            return $this->refuse('body');
        }
        if (preg_match('/^[0-9a-f]{32}\z/', $data['id']) !== 1) {
            return $this->refuse('id');
        }
        $domain = $data['domain'];
        if ($domain !== '' && !$this->domainOk($domain, $own)) {
            return $this->refuse('domain');
        }
        $secure = $from['scheme'] === 'https';
        $cookies = [[
            'value' => $data['id'],
            'max_age' => self::MAX_AGE,
            'domain' => $domain === '' ? null : $domain,
            'secure' => $secure,
        ]];
        if ($domain !== '') {
            $cookies[] = ['value' => '', 'max_age' => 0, 'domain' => null, 'secure' => $secure];
        }
        return ['status' => 204, 'reason' => null, 'cookies' => $cookies];
    }

    /**
     * A refusal.
     *
     * @param string $reason a key of STATUS
     * @return array{status: int, reason: string, cookies: array<int, mixed>}
     */
    private function refuse(string $reason): array
    {
        return ['status' => self::STATUS[$reason], 'reason' => $reason, 'cookies' => []];
    }

    /**
     * The Origin's scheme and lower-case host without port, or null when it is absent,
     * `null`, or not a bare http(s) origin.
     *
     * @param string|null $origin
     * @return array{scheme: string, host: string}|null
     */
    private function origin(?string $origin): ?array
    {
        if ($origin === null || preg_match('#^(https?)://(.+)\z#i', $origin, $m) !== 1) {
            return null;
        }
        $host = $this->host($m[2]);
        return $host === null ? null : ['scheme' => strtolower($m[1]), 'host' => $host];
    }

    /**
     * A host[:port] in lower case without the port, or null when it is not one (a path,
     * userinfo or any other character).
     *
     * @param string|null $value a Host header or the authority of an Origin
     * @return string|null
     */
    private function host(?string $value): ?string
    {
        if ($value === null
            || preg_match('/^([a-z0-9.-]+|\[[0-9a-f:.]+\])(?::[0-9]{1,5})?\z/i', $value, $m) !== 1
        ) {
            return null;
        }
        return strtolower($m[1]);
    }

    /**
     * Whether the probed domain may carry the cookie for this host: lower-case labels with
     * at least one dot, the host itself or a parent of it, never on an IP address. The
     * browser refuses a public suffix on its own.
     *
     * @param string $domain the probed domain, not empty
     * @param string $host the request's normalised host
     * @return bool
     */
    private function domainOk(string $domain, string $host): bool
    {
        if (strlen($domain) > 253 || preg_match('/^[a-z0-9-]+(?:\.[a-z0-9-]+)+\z/', $domain) !== 1) {
            return false;
        }
        if (preg_match('/^[0-9.]+\z/', $host) === 1 || $host[0] === '[') {
            return false;
        }
        return $host === $domain || substr($host, -strlen($domain) - 1) === '.' . $domain;
    }
}
