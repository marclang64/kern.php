<?php

declare(strict_types=1);

namespace Kern\Routing\Exceptions;

/**
 * Indicates that no route matches the requested HTTP method and path.
 */
final class RouteNotFoundException extends \RuntimeException
{
    public function __construct(string $path)
    {
        parent::__construct("Route '{$path}' not found.");
    }
}
