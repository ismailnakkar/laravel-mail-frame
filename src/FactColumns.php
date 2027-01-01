<?php

declare(strict_types=1);

namespace MailFrame;

use MailFrame\Blocks\Fact;

/**
 * How the two columns of a Facts block share a phone's width. A table never makes a column narrower than its longest word,
 * unless that word may break, and then it breaks even where it had room. So only a word that cannot fit may break.
 *
 * @internal
 */
final readonly class FactColumns
{
    /** Characters that a label and its value have side by side on the narrowest phone, 320px wide. */
    private const int ROOM = 28;

    private const string EVEN = '40%';

    /** Room for a long compound word, the rest is for the values. */
    private const string LONG_LABEL = '190px';

    /** Little, so a wallet address stays on one line where the mail has its full 600px. */
    private const string LONG_VALUE = '28%';

    public string $labelWidth;

    /** Whether the labels give up still more on a phone, where every pixel counts for the value. */
    public bool $narrowLabels;

    private bool $fits;

    /** @param  list<Fact>  $rows */
    public function __construct(array $rows)
    {
        $label = self::longestWord(array_column($rows, 'label'));
        $value = self::longestWord(array_column($rows, 'value'));

        $this->fits = $label + $value <= self::ROOM;
        $this->labelWidth = match (true) {
            $this->fits, ($label >= TextWidth::LONG) === ($value >= TextWidth::LONG) => self::EVEN,
            $label >= TextWidth::LONG                                                => self::LONG_LABEL,
            default                                                                  => self::LONG_VALUE,
        };
        $this->narrowLabels = $this->labelWidth === self::LONG_VALUE;
    }

    /** Whether the words of this label or value may break. */
    public function breaks(mixed $text): bool
    {
        return ! $this->fits && new TextWidth($text)->hasLongWord();
    }

    /** @param  list<mixed>  $texts */
    private static function longestWord(array $texts): int
    {
        return max([0, ...array_map(static fn (mixed $text): int => new TextWidth($text)->longestWord, $texts)]);
    }
}
