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
    /** Shorter words, such as an amount, never break. */
    private const int LONG_WORD = 17;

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
        $label = max([0, ...array_map(static fn (Fact $row): int => self::longestWord($row->label), $rows)]);
        $value = max([0, ...array_map(static fn (Fact $row): int => self::longestWord($row->value), $rows)]);

        $this->fits = $label + $value <= self::ROOM;
        $this->labelWidth = match (true) {
            $this->fits, ($label >= self::LONG_WORD) === ($value >= self::LONG_WORD) => self::EVEN,
            $label >= self::LONG_WORD                                                => self::LONG_LABEL,
            default                                                                  => self::LONG_VALUE,
        };
        $this->narrowLabels = $this->labelWidth === self::LONG_VALUE;
    }

    /** Whether the words of this label or value may break. */
    public function breaks(mixed $text): bool
    {
        return ! $this->fits && self::longestWord($text) >= self::LONG_WORD;
    }

    /** In characters, as Blade would print the text. */
    private static function longestWord(mixed $text): int
    {
        $printed = (string)preg_replace('/<br\b[^>]*>/i', ' ', e($text));
        $words = html_entity_decode(strip_tags($printed));

        // Where a line can break: at a space (not a no-break space, so no \s), a zero-width space or a soft hyphen, and
        // anywhere in the scripts that put no spaces between words.
        preg_match_all('/[^ \t\r\n\x{200B}\x{AD}\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]+/u', $words, $found);

        return max([0, ...array_map(mb_strlen(...), $found[0])]);
    }
}
