<?php

declare(strict_types=1);

namespace Test\TinyBlocks\Bsuid\Unit;

use TinyBlocks\Bsuid\Bsuid;

final readonly class Message
{
    public function __construct(public string $text, public Bsuid $sender)
    {
    }
}
