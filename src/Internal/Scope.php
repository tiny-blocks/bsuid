<?php

declare(strict_types=1);

namespace TinyBlocks\Bsuid\Internal;

enum Scope: string
{
    case PORTFOLIO = '';
    case PARENT_ACCOUNT = 'ENT';

    public function isParentAccount(): bool
    {
        return $this === self::PARENT_ACCOUNT;
    }
}
