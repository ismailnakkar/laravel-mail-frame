<?php

declare(strict_types=1);

namespace MailFrame\Blocks;

/** One column of a Table block. */
final readonly class Column
{
    /** @param  bool  $hiddenOnPhone  for a column that a phone has no room for: some mail apps show it all the same */
    public function __construct(public string $heading, public bool $hiddenOnPhone = false) {}
}
