<?php

declare(strict_types=1);

namespace MailFrame\Blocks;

use MailFrame\BlockType;

/** The title of what follows it. */
final class Section implements Block
{
    public BlockType $type {
        get => BlockType::section;
    }

    public function __construct(public readonly string $title) {}
}
