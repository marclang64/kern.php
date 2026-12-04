<?php

declare(strict_types=1);

namespace Kern\Http;

use Kern\Http\Exceptions\InvalidServerParametersException;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;

/**
 * Creates server requests from PHP server parameters.
 */
final class ServerRequestCreator
{
    public function __construct(private readonly ServerRequestFactoryInterface $factory) {}

    /**
     * Creates a server request from the supplied request data.
     *
     * @param array<string, mixed> $server
     * @param array<array-key, mixed> $queryParams
     * @param array<array-key, mixed> $cookieParams
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromArray(array $server, array $queryParams = [], array $cookieParams = []): ServerRequestInterface
    {
        $request = $this->factory->createServerRequest(
            $this->getRequiredParameter($server, 'REQUEST_METHOD'),
            $this->getRequiredParameter($server, 'REQUEST_URI'),
            $server
        );

        return $request
            ->withQueryParams($queryParams)
            ->withCookieParams($cookieParams);
    }

    /**
     * Creates a request from the current PHP superglobals.
     *
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromGlobals(): ServerRequestInterface
    {
        return $this->createFromArray($_SERVER, $_GET, $_COOKIE);
    }

    /**
     * Returns a required server parameter as a non-blank string.
     *
     * @param array<string, mixed> $server
     * @throws InvalidServerParametersException If the parameter is missing or invalid.
     */
    private function getRequiredParameter(array $server, string $key): string
    {
        $value = $server[$key] ?? null;

        if (!is_string($value) || trim($value) === '') {
            throw new InvalidServerParametersException($key);
        }

        return $value;
    }
}
