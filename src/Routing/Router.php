<?php

declare(strict_types=1);

namespace Kern\Routing;

use Kern\Routing\Exceptions\DuplicateRouteException;
use Kern\Routing\Exceptions\RouteNotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class Router
{
    /** @var array<string, array<string, callable>> */
    private array $routes = [];

    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $method = strtoupper($request->getMethod());
        $path = $request->getUri()->getPath();
        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            throw new RouteNotFoundException($path);
        }

        return $handler();
    }

    private function addRoute(string $method, string $path, callable $handler): void
    {
        if (isset($this->routes[$method][$path])) {
            throw new DuplicateRouteException($path);
        }

        $this->routes[$method][$path] = $handler;
    }
}
