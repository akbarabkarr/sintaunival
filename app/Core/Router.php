<?php

declare(strict_types=1);

namespace App\Core;

use Closure;
use Throwable;

/**
 * Router sederhana: mendukung parameter dinamis {id}, middleware
 * berbasis kelas, serta pemisahan controller dan view.
 */
final class Router
{
    /**
     * @var array<int, array{methods: array<int, string>, uri: string, pattern: string, handler: mixed, middleware: array<int, string>}>
     */
    private array $routes = [];

    /**
     * @param array<int, string> $middleware
     */
    public function get(string $uri, mixed $handler, array $middleware = []): void
    {
        $this->add(['GET', 'HEAD'], $uri, $handler, $middleware);
    }

    /**
     * @param array<int, string> $middleware
     */
    public function post(string $uri, mixed $handler, array $middleware = []): void
    {
        $this->add(['POST'], $uri, $handler, $middleware);
    }

    /**
     * @param array<int, string> $middleware
     */
    public function put(string $uri, mixed $handler, array $middleware = []): void
    {
        $this->add(['PUT'], $uri, $handler, $middleware);
    }

    /**
     * @param array<int, string> $middleware
     */
    public function delete(string $uri, mixed $handler, array $middleware = []): void
    {
        $this->add(['DELETE'], $uri, $handler, $middleware);
    }

    /**
     * @param array<int, string> $methods
     * @param array<int, string> $middleware
     */
    public function add(array $methods, string $uri, mixed $handler, array $middleware = []): void
    {
        $uri = '/' . trim($uri, '/');

        $this->routes[] = [
            'methods' => $methods,
            'uri' => $uri,
            'pattern' => $this->compile($uri),
            'handler' => $handler,
            'middleware' => $middleware,
        ];
    }

    public function dispatch(Request $request): Response
    {
        $method = $request->method();
        $allowedMethods = [];

        foreach ($this->routes as $route) {
            if (preg_match($route['pattern'], $request->uri(), $matches) !== 1) {
                continue;
            }

            if (!in_array($method, $route['methods'], true)) {
                $allowedMethods = array_merge($allowedMethods, $route['methods']);
                continue;
            }

            $parameters = [];
            foreach ($matches as $key => $value) {
                if (is_string($key)) {
                    $parameters[$key] = $value;
                }
            }

            return $this->runPipeline(
                $route['middleware'],
                $request,
                fn (Request $request): Response => $this->invoke($route['handler'], $request, $parameters)
            );
        }

        if ($allowedMethods !== []) {
            throw new HttpException(405, 'Metode ' . $method . ' tidak didukung untuk alamat ini.');
        }

        throw new HttpException(404, 'Halaman yang Anda cari tidak ditemukan.');
    }

    /**
     * @param array<int, string> $middleware
     */
    private function runPipeline(array $middleware, Request $request, callable $destination): Response
    {
        $pipeline = array_reduce(
            array_reverse($middleware),
            static function (callable $next, string $definition): callable {
                return static function (Request $request) use ($next, $definition): Response {
                    $parts = explode(':', $definition, 2);
                    $class = $parts[0];
                    $parameter = $parts[1] ?? null;

                    /** @var Middleware $instance */
                    $instance = new $class();

                    return $instance->handle($request, $next, $parameter);
                };
            },
            $destination
        );

        return $pipeline($request);
    }

    /**
     * @param array<string, string> $parameters
     */
    private function invoke(mixed $handler, Request $request, array $parameters): Response
    {
        $arguments = array_merge([$request], array_values($parameters));

        if ($handler instanceof Closure) {
            $result = $handler(...$arguments);
        } elseif (is_array($handler) && count($handler) === 2 && is_string($handler[0])) {
            [$class, $method] = $handler;
            $controller = new $class();
            $result = $controller->{$method}(...$arguments);
        } elseif (is_callable($handler)) {
            $result = $handler(...$arguments);
        } else {
            throw new HttpException(500, 'Handler rute tidak valid.');
        }

        if ($result instanceof Response) {
            return $result;
        }

        if (is_array($result)) {
            return Response::json($result);
        }

        if ($result instanceof Throwable) {
            throw $result;
        }

        return Response::html((string) $result);
    }

    private function compile(string $uri): string
    {
        $pattern = preg_quote($uri, '#');
        $pattern = preg_replace(
            '/\\\\\{([A-Za-z_][A-Za-z0-9_]*)\\\\\}/',
            '(?P<$1>[^/]+)',
            $pattern
        );

        return '#^' . $pattern . '$#';
    }
}
