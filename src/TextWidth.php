<?php

declare(strict_types=1);

namespace MailFrame;

/**
 * How much room a text needs, as its longest word decides how narrow its column can get.
 *
 * @internal
 */
final readonly class TextWidth
{
    /** A text or a word with fewer characters, such as an amount, never breaks. */
    public const int LONG = 17;

    /** In characters, as Blade would print the text. */
    public int $length;

    public int $longestWord;

    public function __construct(mixed $text)
    {
        $printed = html_entity_decode(strip_tags((string)preg_replace('/<br\b[^>]*>/i', ' ', e($text))));

        // Where a line can break: at a space (not a no-break space, so no \s), a zero-width space or a soft hyphen, and
        // anywhere in the scripts that put no spaces between words.
        preg_match_all('/[^ \t\r\n\x{200B}\x{AD}\p{Han}\p{Hiragana}\p{Katakana}\p{Thai}\p{Lao}\p{Khmer}\p{Myanmar}]+/u', $printed, $words);

        $this->length = mb_strlen(trim($printed));
        $this->longestWord = max([0, ...array_map(mb_strlen(...), $words[0])]);
    }

    public function isLong(): bool
    {
        return $this->length >= self::LONG;
    }

    public function hasLongWord(): bool
    {
        return $this->longestWord >= self::LONG;
    }

    /**
     * The largest font size at which the longest word stays on one line of a phone.
     *
     * @param  int  $room  the width of that line, in pixels
     * @param  float  $character  the width of a character, as a part of the font size
     */
    public function fontSize(int $room, float $character, int $smallest, int $largest): int
    {
        return max($smallest, min($largest, (int)($room / (max(1, $this->longestWord) * $character))));
    }
}
