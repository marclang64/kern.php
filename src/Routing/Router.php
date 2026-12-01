<?php

declare(strict_types=1);

namespace Kern\Routing;

use Kern\Routing\Exceptions\DuplicateRouteException;
use Kern\Routing\Exceptions\RouteNotFoundException;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Registers HTTP routes and dispatches incoming requests
 * to their corresponding handlers.
 */
final class Router
{
    /**
     * Registered route handlers indexed by HTTP method and path.
     *
     * @var array<string, array<string, callable(): ResponseInterface>>
     */
    private array $routes = [];

    /**
     * Registers a route for GET requests.
     *
     * @param callable(): ResponseInterface $handler
     * @throws DuplicateRouteException If the route already exists.
     */
    public function get(string $path, callable $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    /**
     * Registers a route for POST requests.
     *
     * @param callable(): ResponseInterface $handler
     * @throws DuplicateRouteException If the route already exists.
     */
    public function post(string $path, callable $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    /**
     * Stores a route handler using the HTTP method and path
     * as a unique combination.
     *
     * @param callable(): ResponseInterface $handler
     * @throws DuplicateRouteException If the route already exists.
     */
    private function addRoute(string $method, string $path, callable $handler): void
    {
        if (isset($this->routes[$method][$path])) {
            throw new DuplicateRouteException($path);
        }

        $this->routes[$method][$path] = $handler;
    }

    /**
     * Dispatches an incoming request to its registered route handler.
     *
     * @throws RouteNotFoundException If no matching route exists.
     */
    public function dispatch(ServerRequestInterface $request): ResponseInterface
    {
        $method = strtoupper($request->getMethod());

        // Route matching ignores query parameters.
        $path = $request->getUri()->getPath();

        $handler = $this->routes[$method][$path] ?? null;

        if ($handler === null) {
            throw new RouteNotFoundException($path);
        }

        return $handler();
    }
}
