<?php

declare(strict_types=1);

namespace Kern\Tests\Routing;

use Kern\Routing\Exceptions\DuplicateRouteException;
use Kern\Routing\Exceptions\RouteNotFoundException;
use Kern\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use PHPUnit\Framework\TestCase;
use Psr\Http\Message\ResponseInterface;

final class RouterTest extends TestCase
{
    public function testDispatchesRegisteredGetRoute(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/', fn(): ResponseInterface => $expectedResponse);

        $request = new ServerRequest('GET', '/');

        $actualResponse = $router->dispatch($request);

        self::assertSame($expectedResponse, $actualResponse);
    }

    public function testDispatchesRegisteredPostRoute(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->post('/', fn(): ResponseInterface => $expectedResponse);

        $request = new ServerRequest('POST', '/');

        $actualResponse = $router->dispatch($request);

        self::assertSame($expectedResponse, $actualResponse);
    }

    public function testSamePathWithDifferentHttpMethods(): void
    {
        $factory = new Psr17Factory();
        $expectedPostResponse = $factory->createResponse(200);
        $expectedGetResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/', fn(): ResponseInterface => $expectedGetResponse);
        $router->post('/', fn(): ResponseInterface => $expectedPostResponse);

        $requestGet = new ServerRequest('GET', '/');
        $requestPost = new ServerRequest('POST', '/');

        $actualGetResponse = $router->dispatch($requestGet);
        $actualPostResponse = $router->dispatch($requestPost);

        self::assertSame($expectedGetResponse, $actualGetResponse);
        self::assertSame($expectedPostResponse, $actualPostResponse);
    }

    public function testDispatchIsCaseInsensitive(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/', fn(): ResponseInterface => $expectedResponse);

        $request = new ServerRequest('get', '/');

        $actualResponse = $router->dispatch($request);

        self::assertSame($expectedResponse, $actualResponse);
    }

    public function testDispatchIgnoresQueryParameters(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/', fn(): ResponseInterface => $expectedResponse);

        $request = new ServerRequest('GET', '/?parameter=test');

        $actualResponse = $router->dispatch($request);

        self::assertSame($expectedResponse, $actualResponse);
    }

    public function testUnknownRouteThrowsException(): void
    {
        $router = new Router();

        $request = new ServerRequest('GET', '/404');

        $this->expectException(RouteNotFoundException::class);
        $this->expectExceptionMessageIsOrContains("Route '/404' not found.");

        $router->dispatch($request);
    }

    public function testDifferentHttpMethodThrowsException(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/about', fn(): ResponseInterface => $expectedResponse);

        $request = new ServerRequest('POST', '/about');

        $this->expectException(RouteNotFoundException::class);
        $this->expectExceptionMessageIsOrContains("Route '/about' not found.");

        $router->dispatch($request);
    }

    public function testDuplicateRouteRegistrationThrowsException(): void
    {
        $factory = new Psr17Factory();
        $expectedResponse = $factory->createResponse(200);

        $router = new Router();
        $router->get('/about', fn(): ResponseInterface => $expectedResponse);

        $this->expectException(DuplicateRouteException::class);
        $this->expectExceptionMessageIsOrContains("Route '/about' already exists.");

        $router->get('/about', fn(): ResponseInterface => $expectedResponse);
    }
}
