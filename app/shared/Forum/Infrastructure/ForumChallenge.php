<?php

declare(strict_types=1);

namespace app\shared\Forum\Infrastructure;

/**
 * The JavaScript challenge the forum answers with HTTP 418. The page sets a
 * cookie through document.cookie and redirects itself to the same address
 * with an attempt marker; a browser runs the script and comes back with the
 * cookie, so a plain HTTP client has to repeat the same two steps to get the
 * page.
 */
final class ForumChallenge
{
    public function __construct(
        public readonly string $cookieName,
        public readonly string $cookieValue,
        public readonly string $location,
    ) {
    }

    /**
     * Reads the cookie and the redirect address from the challenge page and
     * resolves the address against the request it answers. Returns null when
     * the body is not a challenge, so the caller keeps the 418 as an error.
     */
    public static function parse(string $body, string $requestUrl): ?self
    {
        if (preg_match('~document\.cookie\s*=\s*["\']([^"\']+)["\']~', $body, $cookieMatch) !== 1) {
            return null;
        }
        if (
            preg_match(
                '~(?:document|window)\.location(?:\.href)?\s*=\s*["\']([^"\']+)["\']~',
                $body,
                $locationMatch,
            ) !== 1
        ) {
            return null;
        }

        $pair = trim(explode(';', $cookieMatch[1], 2)[0]);
        $equals = strpos($pair, '=');
        if ($equals === false) {
            return null;
        }
        $name = trim(substr($pair, 0, $equals));
        $value = trim(substr($pair, $equals + 1));
        if ($name === '' || $value === '') {
            return null;
        }

        $location = html_entity_decode(trim($locationMatch[1]), ENT_QUOTES | ENT_HTML5);
        $location = self::absoluteLocation($location, $requestUrl);
        if ($location === null) {
            return null;
        }

        return new self($name, $value, $location);
    }

    private static function absoluteLocation(string $location, string $requestUrl): ?string
    {
        if ($location === '') {
            return null;
        }
        if (preg_match('~^https?://~i', $location) === 1) {
            $parts = parse_url($location);
            return is_array($parts) && isset($parts['host']) ? $location : null;
        }
        if (str_starts_with($location, '//')) {
            $request = parse_url($requestUrl);
            return is_array($request) && isset($request['scheme'], $request['host'])
                ? $request['scheme'] . ':' . $location
                : null;
        }
        if (str_starts_with($location, '/')) {
            $request = parse_url($requestUrl);
            if (!is_array($request) || !isset($request['scheme'], $request['host'])) {
                return null;
            }
            $port = isset($request['port']) ? ':' . $request['port'] : '';
            return $request['scheme'] . '://' . $request['host'] . $port . $location;
        }

        return null;
    }
}
