<?php

declare(strict_types=1);

namespace MailFrame\Blocks;

use InvalidArgumentException;
use MailFrame\BlockType;

/** Rows under column headings. A cell prints as Blade would print it. */
final class Table implements Block
{
    public BlockType $type {
        get => BlockType::table;
    }

    /**
     * @param  list<Column>  $columns
     * @param  list<list<mixed>>  $rows  a cell for each column
     */
    public function __construct(public readonly array $columns, public readonly array $rows)
    {
        foreach ($rows as $index => $cells) {
            if (count($cells) !== count($columns)) {
                throw new InvalidArgumentException(sprintf('Row %d has %d cells for %d columns.', $index, count($cells), count($columns)));
            }
        }
    }

    public function hidesOnPhone(): bool
    {
        return array_any($this->columns, static fn (Column $column): bool => $column->hiddenOnPhone);
    }
}
