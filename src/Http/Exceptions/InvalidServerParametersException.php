<?php

declare(strict_types=1);

namespace Kern\Http\Exceptions;

final class InvalidServerParametersException extends \InvalidArgumentException
{
    public function __construct(string $parameter)
    {
        parent::__construct("Server parameter '{$parameter}' is missing or invalid.");
    }
}
