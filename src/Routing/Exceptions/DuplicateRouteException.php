<?php

declare(strict_types=1);

namespace Kern\Routing\Exceptions;

/**
 * Indicates that a route is already registered for the same HTTP method and path.
 */
final class DuplicateRouteException extends \LogicException
{
    public function __construct(string $path)
    {
        parent::__construct("Route '{$path}' already exists.");
    }
}
