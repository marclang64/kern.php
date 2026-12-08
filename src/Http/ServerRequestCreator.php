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
     * @param array<array-key, mixed>|object|null $parsedBody
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromArray(
        array $server,
        array $queryParams = [],
        array $cookieParams = [],
        array|object|null $parsedBody = null,
    ): ServerRequestInterface {
        $request = $this->factory->createServerRequest(
            $this->getRequiredParameter($server, 'REQUEST_METHOD'),
            $this->getRequiredParameter($server, 'REQUEST_URI'),
            $server,
        );

        foreach ($this->extractHeaders($server) as $name => $value) {
            $request = $request->withHeader($name, $value);
        }

        return $request
            ->withQueryParams($queryParams)
            ->withCookieParams($cookieParams)
            ->withParsedBody($parsedBody);
    }

    /**
     * Extracts HTTP headers from PHP server parameters.
     *
     * @param array<string, mixed> $server
     * @return array<string, string>
     */
    private function extractHeaders(array $server): array
    {
        $headers = [];

        foreach ($server as $key => $value) {
            if (!is_string($value)) {
                continue;
            }

            if (str_starts_with($key, 'HTTP_')) {
                $key = substr($key, 5);
            } elseif (!in_array($key, ['CONTENT_TYPE', 'CONTENT_LENGTH'], true)) {
                continue;
            }

            $key = str_replace('_', '-', $key);
            $key = ucwords(strtolower($key), '-');
            $headers[$key] = $value;
        }

        return $headers;
    }

    /**
     * Creates a request from the current PHP superglobals.
     *
     * @throws InvalidServerParametersException If a required parameter is missing or invalid.
     */
    public function createFromGlobals(): ServerRequestInterface
    {
        return $this->createFromArray(
            $_SERVER,
            $_GET,
            $_COOKIE,
            $this->resolveParsedBody($_SERVER, $_POST)
        );
    }

    /**
     * Resolves the parsed body for supported POST form requests.
     *
     * @param array<string, mixed> $server
     * @param array<array-key, mixed> $post
     * @return array<array-key, mixed>|null
     * @throws InvalidServerParametersException If the request method is missing or invalid.
     */
    private function resolveParsedBody(array $server, array $post): ?array
    {
        $method = strtoupper($this->getRequiredParameter($server, 'REQUEST_METHOD'));

        if ($method !== 'POST') {
            return null;
        }

        $contentType = $server['CONTENT_TYPE'] ?? '';

        if (!is_string($contentType)) {
            return null;
        }

        $contentType = explode(';', $contentType, 2)[0];
        $contentType = strtolower(trim($contentType));

        $allowedContentTypes = [
            'application/x-www-form-urlencoded',
            'multipart/form-data',
        ];

        if (!in_array($contentType, $allowedContentTypes, true)) {
            return null;
        }

        return $post;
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
