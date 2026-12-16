<?php

namespace Modules\Relay\Exceptions;

use RuntimeException;

/** The line's subscription is expired or suspended: the sender gets 402 and keeps the SMS queued. */
class LineInactive extends RuntimeException
{
    public function __construct(public readonly string $status)
    {
        parent::__construct("Line is {$status}.");
    }
}
