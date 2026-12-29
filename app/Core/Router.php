<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Minimal router: patterns like /movie/{id} map to Controller@method.
 */
final class Router
{
    /** @var array<int,array{method:string,regex:string,keys:array<int,string>,handler:string}> */
    private $routes = [];

    public function get(string $pattern, string $handler): void
    {
        $this->add('GET', $pattern, $handler);
    }

    public function post(string $pattern, string $handler): void
    {
        $this->add('POST', $pattern, $handler);
    }

    public function any(string $pattern, string $handler): void
    {
        $this->add('*', $pattern, $handler);
    }

    private function add(string $method, string $pattern, string $handler): void
    {
        $keys  = [];
        $regex = preg_replace_callback('#\{([a-zA-Z_]+)\}#', static function (array $m) use (&$keys): string {
            $keys[] = $m[1];
            return '([^/]+)';
        }, $pattern);

        $this->routes[] = [
            'method'  => $method,
            'regex'   => '#^' . $regex . '$#',
            'keys'    => $keys,
            'handler' => $handler,
        ];
    }

    public function dispatch(string $method, string $path): void
    {
        $path = '/' . trim($path, '/');
        if ($path === '//') {
            $path = '/';
        }

        foreach ($this->routes as $route) {
            if ($route['method'] !== '*' && $route['method'] !== $method) {
                continue;
            }
            if (!preg_match($route['regex'], $path, $matches)) {
                continue;
            }
            array_shift($matches);
            $params = [];
            foreach ($route['keys'] as $i => $key) {
                $params[$key] = isset($matches[$i]) ? urldecode($matches[$i]) : null;
            }
            $this->call($route['handler'], $params);
            return;
        }

        http_response_code(404);
        View::render('errors/404', ['title' => 'Page not found']);
    }

    /**
     * @param array<string,string|null> $params
     */
    private function call(string $handler, array $params): void
    {
        $parts      = explode('@', $handler);
        $class      = 'App\\Controllers\\' . $parts[0];
        $methodName = isset($parts[1]) ? $parts[1] : 'index';

        if (!class_exists($class)) {
            throw new \RuntimeException('Controller not found: ' . $class);
        }
        $controller = new $class();
        if (!method_exists($controller, $methodName)) {
            throw new \RuntimeException('Action not found: ' . $class . '::' . $methodName);
        }
        $controller->{$methodName}($params);
    }
}
