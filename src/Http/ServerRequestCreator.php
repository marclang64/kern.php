<?php

declare(strict_types=1);

namespace Kern\Http;

use Kern\Http\Exceptions\InvalidServerParametersException;
use Psr\Http\Message\ServerRequestFactoryInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ServerRequestCreator
{
    public function __construct(private readonly ServerRequestFactoryInterface $factory) {}

    /**
     * @param array<string, mixed> $server
     */
    public function createFromArray(array $server): ServerRequestInterface
    {
        return $this->factory->createServerRequest(
            $this->getRequiredParameter($server, 'REQUEST_METHOD'),
            $this->getRequiredParameter($server, 'REQUEST_URI'),
            $server
        );
    }

    public function createFromGlobals(): ServerRequestInterface
    {
        return $this->createFromArray($_SERVER);
    }

    /**
     * @param array<string, mixed> $server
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
