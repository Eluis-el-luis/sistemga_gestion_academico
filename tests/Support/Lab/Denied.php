<?php

declare(strict_types=1);

namespace Tests\Support\Lab;

final class Denied extends \RuntimeException
{
    public function __construct(string $code)
    {
        // Only constant reason codes: never config arrays, URLs or nested exceptions.
        parent::__construct('SGA_LAB_'.$code);
    }
}
