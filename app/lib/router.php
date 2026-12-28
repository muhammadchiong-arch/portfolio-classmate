<?php
declare(strict_types=1);

/** The short names used in fallback addresses: index.php?r=project&u=...&p=... */
const FALLBACK_KEYS = ['username' => 'u', 'slug' => 'p'];

/** All public routes. A route is added only when its page exists. */
function routes(): array
{
    static $routes = null;
    return $routes ??= require APP_ROOT . '/app/routes.php';
}

/**
 * Builds the address of a route, in the style chosen by PRETTY_URLS.
 * Example: url('portfolio', ['username' => 'ana'])
 */
function url(string $name, array $params = [], array $query = [], ?bool $pretty = null): string
{
    $route = routes()[$name] ?? throw new LogicException("Unknown route: $name");
    return config('BASE_URL') . build_path($name, $route['path'], $params, $query, $pretty ?? (bool) config('PRETTY_URLS'));
}

function build_path(string $name, string $pattern, array $params, array $query, bool $pretty): string
{
    preg_match_all('/\{(\w+)\}/', $pattern, $found);
    $short = ['r' => $name];
    foreach ($found[1] as $key) {
        if (!isset($params[$key]) || $params[$key] === '') {
            throw new LogicException("Route $name needs a value for $key");
        }
        $short[FALLBACK_KEYS[$key]] = $params[$key];
        $pattern = str_replace('{' . $key . '}', rawurlencode((string) $params[$key]), $pattern);
    }

    if (!$pretty) {
        return '/index.php?' . http_build_query($short + $query);
    }
    return $pattern . ($query ? '?' . http_build_query($query) : '');
}

/**
 * Finds which route an address belongs to.
 * Returns [name, params], or null when nothing matches.
 */
function match_route(array $routes, string $basePath, string $requestUri, array $get): ?array
{
    $path = rawurldecode(explode('?', $requestUri, 2)[0]);

    // Fallback style: index.php?r=name
    $isFrontPage = str_ends_with($path, '/') || str_ends_with($path, '/index.php');
    if ($isFrontPage && isset($get['r'])) {
        $name = $get['r'];
        if (!is_string($name) || !isset($routes[$name])) {
            return null;
        }
        preg_match_all('/\{(\w+)\}/', $routes[$name]['path'], $found);
        $params = [];
        foreach ($found[1] as $key) {
            $value = $get[FALLBACK_KEYS[$key]] ?? '';
            if (!is_string($value) || !is_route_value($value)) {
                return null;
            }
            $params[$key] = $value;
        }
        return [$name, $params];
    }

    // Clean style: remove the folder the app lives in, then compare.
    // Windows ignores upper and lower case in folder names, so we do too.
    if ($basePath !== '' && stripos($path . '/', $basePath . '/') !== 0) {
        return null;
    }
    $path = substr($path, strlen($basePath));
    $path = $path === '/index.php' ? '/' : '/' . trim($path, '/');

    foreach ($routes as $name => $route) {
        $regex = preg_replace('/\\\\\{(\w+)\\\\\}/', '(?<$1>[^/]+)', preg_quote($route['path'], '~'));
        if (preg_match('~\A' . $regex . '\z~', $path, $match)) {
            $params = array_filter($match, 'is_string', ARRAY_FILTER_USE_KEY);
            foreach ($params as $value) {
                if (!is_route_value($value)) {
                    return null;
                }
            }
            return [$name, $params];
        }
    }

    return null;
}

/** Usernames and slugs only ever contain these characters. */
function is_route_value(string $value): bool
{
    return preg_match('/\A[a-z0-9-]{1,80}\z/', $value) === 1;
}

function dispatch(): void
{
    $basePath = (string) parse_url(config('BASE_URL'), PHP_URL_PATH);
    $uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
    $match = match_route(routes(), $basePath, $uri, $_GET);

    if ($match === null) {
        // The most common setup mistake deserves a clear message.
        $path = rawurldecode(explode('?', $uri, 2)[0]);
        if (is_local() && $basePath !== '' && stripos($path . '/', $basePath . '/') !== 0) {
            throw new SetupException("You opened $path, but BASE_URL in config.local.php ends with $basePath. Make them match.");
        }
        not_found();
    }

    [$name, $params] = $match;
    $route = routes()[$name];

    if (!empty($route['local_only']) && !is_local()) {
        not_found();
    }

    $method = $_SERVER['REQUEST_METHOD'] === 'HEAD' ? 'GET' : $_SERVER['REQUEST_METHOD'];
    if (!in_array($method, $route['methods'], true)) {
        throw new HttpException(405, ['Allow' => implode(', ', $route['methods'])]);
    }

    ($route['handler'])($params);
}
