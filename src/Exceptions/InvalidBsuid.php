<?php

declare(strict_types=1);

namespace TinyBlocks\Bsuid\Exceptions;

use InvalidArgumentException;

/**
 * Raised when a value is not a business-scoped user ID.
 *
 * <p>Neither the message nor the frames of this library in the stack trace carry the rejected value, because a
 * BSUID identifies a person and an exception usually ends up in a log.</p>
 */
final class InvalidBsuid extends InvalidArgumentException
{
    public function __construct()
    {
        parent::__construct(message: 'The value is not a valid business-scoped user ID.');
    }
}
