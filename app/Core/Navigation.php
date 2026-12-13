<?php

declare(strict_types=1);

namespace App\Core;

final class Navigation
{
    /** @var array<string, list<string>> */
    private const LIST_PATHS = [
        'voyageurs' => ['/', '/voyageurs'],
        'trajets' => ['/trajets'],
        'departs' => ['/departs'],
        'reservations' => ['/reservations'],
        'vehicules' => ['/vehicules'],
        'comptes' => ['/admin/utilisateurs'],
    ];

    public static function rememberList(string $key): void
    {
        if (!isset(self::LIST_PATHS[$key])) {
            return;
        }

        $requestUri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
        $path = parse_url($requestUri, PHP_URL_PATH);
        if (!is_string($path) || !in_array($path, self::LIST_PATHS[$key], true)) {
            return;
        }

        $query = parse_url($requestUri, PHP_URL_QUERY);
        $_SESSION['list_context'][$key] = $path . (is_string($query) && $query !== '' ? '?' . $query : '');
    }

    public static function listUrl(string $key, string $fallback): string
    {
        $url = $_SESSION['list_context'][$key] ?? $fallback;
        $path = is_string($url) ? parse_url($url, PHP_URL_PATH) : false;
        if (!is_string($path) || !in_array($path, self::LIST_PATHS[$key] ?? [], true)) {
            return $fallback;
        }

        return $url;
    }

    /** @param array<string, string|int> $overrides */
    public static function withQuery(string $url, array $overrides): string
    {
        $path = parse_url($url, PHP_URL_PATH);
        if (!is_string($path) || !str_starts_with($path, '/')) {
            return '/';
        }
        $queryString = parse_url($url, PHP_URL_QUERY);
        $query = [];
        if (is_string($queryString)) {
            parse_str($queryString, $query);
        }
        $query = array_merge($query, $overrides);

        return $path . ($query === [] ? '' : '?' . http_build_query($query));
    }
}
