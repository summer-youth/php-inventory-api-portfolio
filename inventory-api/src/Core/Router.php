<?php

namespace Core;

class Router
{
    private array $routes = [];

    /**
     * Register a route.
     *
     * @param string   $method   HTTP method (GET, POST, PUT, DELETE)
     * @param string   $pattern  URI pattern, supports {id} placeholders
     * @param callable $handler  Callable to invoke on match
     */
    public function add(string $method, string $pattern, callable $handler): void
    {
        // Convert {param} placeholders to named capture groups
        $regex = preg_replace('/\{(\w+)\}/', '(?P<$1>[^/]+)', $pattern);
        $regex = '#^' . $regex . '$#';

        $this->routes[] = [
            'method'  => strtoupper($method),
            'regex'   => $regex,
            'handler' => $handler,
        ];
    }

    public function get(string $pattern, callable $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, callable $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function put(string $pattern, callable $handler): void
    {
        $this->add('PUT', $pattern, $handler);
    }

    public function delete(string $pattern, callable $handler): void
    {
        $this->add('DELETE', $pattern, $handler);
    }

    /**
     * Dispatch the current request to a matching route.
     */
    public function dispatch(): void
    {
        $method = strtoupper($_SERVER['REQUEST_METHOD']);
        $uri    = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

        // Normalize trailing slash
        $uri = rtrim($uri, '/') ?: '/';

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }

            if (preg_match($route['regex'], $uri, $matches)) {
                // Extract only named captures (string keys)
                $params = array_filter(
                    $matches,
                    fn($key) => is_string($key),
                    ARRAY_FILTER_USE_KEY
                );

                call_user_func($route['handler'], $params);
                return;
            }
        }

        // Check if the URI matches any route with a different method
        foreach ($this->routes as $route) {
            if (preg_match($route['regex'], $uri)) {
                Response::error('Method not allowed', 405);
                return;
            }
        }

        Response::notFound('Endpoint not found');
    }
}
