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
     * Creates a request using REQUEST_METHOD and REQUEST_URI,
     * preserving the supplied server parameters.
     *
     * @param array<string, mixed> $server
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromArray(array $server): ServerRequestInterface
    {
        return $this->factory->createServerRequest(
            $this->getRequiredParameter($server, 'REQUEST_METHOD'),
            $this->getRequiredParameter($server, 'REQUEST_URI'),
            $server
        );
    }

    /**
     * Creates a request from the current $_SERVER superglobal.
     *
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromGlobals(): ServerRequestInterface
    {
        return $this->createFromArray($_SERVER);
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
