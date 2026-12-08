<?php

declare(strict_types=1);

namespace Kern\Tests\Http;

use Kern\Http\Exceptions\InvalidServerParametersException;
use Kern\Http\ServerRequestCreator;
use Nyholm\Psr7\Factory\Psr17Factory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class ServerRequestCreatorTest extends TestCase
{
    public function testCreatesServerRequestFromArray(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame('GET', $request->getMethod());
        self::assertSame('/about', $request->getUri()->getPath());
    }

    public function testPreservesServerParameters(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
            'SERVER_NAME' => 'localhost',
            'SERVER_PORT' => '8000',
            'REMOTE_ADDR' => '127.0.0.1',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame($server, $request->getServerParams());
    }

    public function testMissingRequestMethodThrowsException(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_URI' => '/about',
        ];

        $this->expectException(InvalidServerParametersException::class);
        $this->expectExceptionMessageIsOrContains("Server parameter 'REQUEST_METHOD' is missing or invalid.");

        $creator->createFromArray($server);
    }

    public function testMissingRequestUriThrowsException(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
        ];

        $this->expectException(InvalidServerParametersException::class);
        $this->expectExceptionMessageIsOrContains("Server parameter 'REQUEST_URI' is missing or invalid.");

        $creator->createFromArray($server);
    }

    /**
     * Provides invalid values for each required server parameter.
     *
     * @return array<string, array{string, mixed}>
     */
    public static function invalidServerParameterProvider(): array
    {
        $data = [];

        $parameters = ['REQUEST_METHOD', 'REQUEST_URI'];

        $values = [
            'null' => null,
            'integer' => 123,
            'array' => [],
            'empty string' => '',
            'whitespace' => ' ',
        ];

        foreach ($parameters as $parameter) {
            foreach ($values as $name => $value) {
                $data["{$parameter} - {$name}"] = [$parameter, $value];
            }
        }

        return $data;
    }

    #[DataProvider('invalidServerParameterProvider')]
    public function testInvalidServerParameterThrowsException(string $parameter, mixed $value): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
        ];

        $server[$parameter] = $value;

        $this->expectException(InvalidServerParametersException::class);
        $this->expectExceptionMessageIsOrContains("Server parameter '$parameter' is missing or invalid.");

        $creator->createFromArray($server);
    }

    public function testCreatesServerRequestFromGlobals(): void
    {
        $originalServer = $_SERVER;
        $originalGet = $_GET;
        $originalCookie = $_COOKIE;

        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $serverParams = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about?category=games&page=2',
        ];

        $queryParams = [
            'category' => 'games',
            'page' => '2',
        ];

        $cookieParams = [
            'name' => 'john',
            'timestamp' => '429094800',
        ];

        try {
            $_SERVER = $serverParams;
            $_GET = $queryParams;
            $_COOKIE = $cookieParams;

            $request = $creator->createFromGlobals();

            self::assertSame('GET', $request->getMethod());
            self::assertSame('/about', $request->getUri()->getPath());
            self::assertSame($serverParams, $request->getServerParams());
            self::assertSame($queryParams, $request->getQueryParams());
            self::assertSame($cookieParams, $request->getCookieParams());
        } finally {
            // Restore global state to prevent interference with other tests.
            $_SERVER = $originalServer;
            $_GET = $originalGet;
            $_COOKIE = $originalCookie;
        }
    }

    public function testCreatesServerRequestWithQueryParams(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/products?category=games&page=2',
        ];

        $queryParams = [
            'category' => 'games',
            'page' => '2',
        ];

        $request = $creator->createFromArray($server, $queryParams);

        self::assertSame($queryParams, $request->getQueryParams());
    }

    public function testCreatesServerRequestWithoutQueryParams(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/products',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame([], $request->getQueryParams());
    }

    public function testCreatesServerRequestWithCookieParams(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
        ];

        $cookieParams = [
            'name' => 'john',
            'timestamp' => '429094800',
        ];

        $request = $creator->createFromArray($server, [], $cookieParams);

        self::assertSame($cookieParams, $request->getCookieParams());
    }

    public function testCreatesServerRequestWithoutCookieParams(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame([], $request->getCookieParams());
    }

    public function testCreatesServerRequestWithArrayParsedBody(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/login',
        ];

        $parsedBody = [
            'username' => 'john',
            'password' => 'example',
        ];

        $request = $creator->createFromArray($server, parsedBody: $parsedBody);

        self::assertSame($parsedBody, $request->getParsedBody());
    }

    public function testCreatesServerRequestWithObjectParsedBody(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/login',
        ];

        $parsedBody = new \stdClass();
        $parsedBody->username = 'john';

        $request = $creator->createFromArray($server, parsedBody: $parsedBody);

        self::assertSame($parsedBody, $request->getParsedBody());
    }

    public function testCreatesServerRequestWithEmptyParsedBody(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/login',
        ];

        $parsedBody = [];

        $request = $creator->createFromArray($server, parsedBody: $parsedBody);

        self::assertSame($parsedBody, $request->getParsedBody());
    }

    public function testCreatesServerRequestWithoutParsedBody(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/login',
        ];

        $request = $creator->createFromArray($server);

        self::assertNull($request->getParsedBody());
    }

    /**
     * Provides test cases for parsed body resolution.
     *
     * @return array<string, array{
     *     string,
     *     mixed,
     *     array<array-key, mixed>,
     *     array<array-key, mixed>|null
     * }>
     */
    public static function parsedBodyProvider(): array
    {
        return [
            'urlencoded form' => [
                'POST',
                'application/x-www-form-urlencoded',
                ['username' => 'john'],
                ['username' => 'john'],
            ],
            'multipart form' => [
                'POST',
                'multipart/form-data',
                ['username' => 'john'],
                ['username' => 'john'],
            ],
            'multipart form with boundary' => [
                'POST',
                'multipart/form-data; boundary=ABC',
                ['username' => 'john'],
                ['username' => 'john'],
            ],
            'uppercase content type' => [
                'POST',
                'APPLICATION/X-WWW-FORM-URLENCODED',
                ['username' => 'john'],
                ['username' => 'john'],
            ],
            'json request' => [
                'POST',
                'application/json',
                [],
                null,
            ],
            'missing content type' => [
                'POST',
                null,
                [],
                null,
            ],
            'invalid content type' => [
                'POST',
                123,
                [],
                null,
            ],
            'get request with form content type' => [
                'GET',
                'application/x-www-form-urlencoded',
                ['username' => 'john'],
                null,
            ],
            'empty form' => [
                'POST',
                'application/x-www-form-urlencoded',
                [],
                [],
            ],
        ];
    }

    /**
     * @param array<array-key, mixed> $post
     * @param array<array-key, mixed>|null $expectedParsedBody
     */
    #[DataProvider('parsedBodyProvider')]
    public function testResolvesParsedBodyFromGlobals(
        string $method,
        mixed $contentType,
        array $post,
        ?array $expectedParsedBody,
    ): void {
        $originalServer = $_SERVER;
        $originalGet = $_GET;
        $originalCookie = $_COOKIE;
        $originalPost = $_POST;

        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $serverParams = [
            'REQUEST_METHOD' => $method,
            'REQUEST_URI' => '/login',
        ];

        if ($contentType !== null) {
            $serverParams['CONTENT_TYPE'] = $contentType;
        }

        try {
            $_SERVER = $serverParams;
            $_GET = [];
            $_COOKIE = [];
            $_POST = $post;

            $request = $creator->createFromGlobals();

            self::assertSame($expectedParsedBody, $request->getParsedBody());
        } finally {
            // Restore global state to prevent interference with other tests.
            $_SERVER = $originalServer;
            $_GET = $originalGet;
            $_COOKIE = $originalCookie;
            $_POST = $originalPost;
        }
    }

    public function testCreatesServerRequestWithHeaders(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
            'HTTP_HOST' => 'localhost:8000',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_USER_AGENT' => 'Mozilla/5.0',
            'HTTP_X_HTTP_VERSION' => '1.1',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame($server['HTTP_HOST'], $request->getHeaderLine('Host'));
        self::assertSame($server['HTTP_ACCEPT'], $request->getHeaderLine('Accept'));
        self::assertSame($server['HTTP_USER_AGENT'], $request->getHeaderLine('User-Agent'));
        self::assertSame($server['HTTP_X_HTTP_VERSION'], $request->getHeaderLine('X-Http-Version'));
    }

    public function testCreatesServerRequestWithContentHeaders(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'POST',
            'REQUEST_URI' => '/login',
            'CONTENT_TYPE' => 'application/json',
            'CONTENT_LENGTH' => '128',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame($server['CONTENT_TYPE'], $request->getHeaderLine('Content-Type'));
        self::assertSame($server['CONTENT_LENGTH'], $request->getHeaderLine('Content-Length'));
    }

    public function testIgnoresNonHeaderServerParameters(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
            'SERVER_PORT' => '8000',
            'SERVER_NAME' => 'localhost',
            'REMOTE_ADDR' => '127.0.0.1',
            'HTTP_ACCEPT' => 'application/json',
        ];

        $request = $creator->createFromArray($server);

        self::assertFalse($request->hasHeader('Server-Port'));
        self::assertFalse($request->hasHeader('Server-Name'));
        self::assertFalse($request->hasHeader('Remote-Addr'));
    }

    public function testIgnoresNonStringHeaderValues(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
            'HTTP_ACCEPT' => 123,
            'HTTP_USER_AGENT' => null,
            'HTTP_X_CUSTOM' => ['value'],
            'HTTP_X_ENABLED' => true,
        ];

        $request = $creator->createFromArray($server);

        self::assertFalse($request->hasHeader('Accept'));
        self::assertFalse($request->hasHeader('User-Agent'));
        self::assertFalse($request->hasHeader('X-Custom'));
        self::assertFalse($request->hasHeader('X-Enabled'));
    }

    public function testCreatesServerRequestWithoutHeaders(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame([], $request->getHeaders());
    }

    public function testPreservesHeaderValues(): void
    {
        $factory = new Psr17Factory();
        $creator = new ServerRequestCreator($factory);

        $server = [
            'REQUEST_METHOD' => 'GET',
            'REQUEST_URI' => '/about',
            'HTTP_ACCEPT' => 'application/json, text/html',
        ];

        $request = $creator->createFromArray($server);

        self::assertSame(
            [$server['HTTP_ACCEPT']],
            $request->getHeader('Accept'),
        );
    }
}
