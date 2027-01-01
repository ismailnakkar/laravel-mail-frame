<?php

declare(strict_types=1);

namespace MailFrame\Blocks;

use MailFrame\BlockType;
use MailFrame\Tone;

/** What the mail is about, such as an amount, in large letters. The value prints as Blade would print it. */
final class Figure implements Block
{
    public BlockType $type {
        get => BlockType::figure;
    }

    public function __construct(public readonly string $label, public readonly mixed $value, public readonly Tone $tone) {}
}
