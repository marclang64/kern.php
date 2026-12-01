<?php

declare(strict_types=1);

require dirname(__DIR__, 2) . '/vendor/autoload.php';

use Kern\Routing\Router;
use Nyholm\Psr7\Factory\Psr17Factory;
use Nyholm\Psr7\ServerRequest;
use Psr\Http\Message\ResponseInterface;

$factory = new Psr17Factory();

$router = new Router();

$router->get('/', function () use ($factory): ResponseInterface {
    $response = $factory->createResponse(200);
    $response->getBody()->write('Welcome to Kern!');
    $response = $response->withHeader('Content-Type', 'text/plain');

    return $response;
});

// Simulate a request without reading PHP superglobals.
$requestHome = new ServerRequest('GET', '/');
$response = $router->dispatch($requestHome);

// Inspect the response rather than emit an HTTP response.
echo $response->getStatusCode() . PHP_EOL;
echo $response->getHeaderLine('Content-Type') . PHP_EOL;
echo (string) $response->getBody() . PHP_EOL;
