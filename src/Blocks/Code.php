<?php

declare(strict_types=1);

namespace MailFrame\Blocks;

use MailFrame\BlockType;
use MailFrame\Tone;
use SensitiveParameter;

/** A one-time code in large letters, to type or to copy. */
final class Code implements Block
{
    public BlockType $type {
        get => BlockType::code;
    }

    public function __construct(#[SensitiveParameter] public readonly string $code, public readonly Tone $tone) {}
}
