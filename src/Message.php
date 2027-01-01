<?php

declare(strict_types=1);

namespace MailFrame;

use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Notifications\Action;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Arr;
use Illuminate\Support\HtmlString;
use MailContent\Blocks as ContentBlocks;
use MailContent\Content;
use MailFrame\Blocks\Bullets;
use MailFrame\Blocks\Button;
use MailFrame\Blocks\Code;
use MailFrame\Blocks\Column;
use MailFrame\Blocks\Fact;
use MailFrame\Blocks\Facts;
use MailFrame\Blocks\Figure;
use MailFrame\Blocks\Line;
use MailFrame\Blocks\Panel;
use MailFrame\Blocks\Section;
use MailFrame\Blocks\Table;
use SensitiveParameter;

/** Blocks print in call order, which intro and outro lines cannot do. A string is text; owned markup is an Htmlable. */
class Message extends MailMessage
{
    public const string FIRST_STRONG_ISOLATE = "\u{2068}";

    public const string POP_DIRECTIONAL_ISOLATE = "\u{2069}";

    /**
     * The view-data key of the mail's tone, which also marks a frame mail for the plain-text listener.
     *
     * @internal
     */
    public const string TONE_KEY = 'tone';

    /**
     * The block classes rather than their interface, so a caller reads a block's own properties with no instanceof.
     *
     * @var list<Line|Bullets|Facts|Panel|Button|Section|Figure|Code|Table>
     */
    public array $blocks = [];

    /** @param  Tone  $neutral  the default for tone() and every panel, and the ground of a figure and a code */
    public function __construct(private readonly Tone $neutral)
    {
        // A view, never the markdown pipeline: Markdown::render() re-serialises through DOMDocument.
        $this->view('mail-frame::email', [self::TONE_KEY => $neutral]);
    }

    /**
     * Adds to the frame's data, where MailMessage would wipe it. text() lands here too.
     *
     * @param  array<view-string>|view-string  $view
     * @param  array<string, mixed>  $data
     */
    public function view($view, array $data = []): static
    {
        return parent::view($view, $data + $this->viewData);
    }

    public function tone(Tone $tone): static
    {
        $this->viewData[self::TONE_KEY] = $tone;

        return $this;
    }

    /** The frame of this mail alone; unset, it is the config's. */
    public function look(Look $look): static
    {
        $this->viewData['look'] = $look;

        return $this;
    }

    /** The line a client shows after the subject; unset, it scrapes the body. */
    public function preheader(string $text): static
    {
        $this->viewData['preheader'] = $text;

        return $this;
    }

    public function heading(string $text): static
    {
        $this->viewData['heading'] = $text;

        return $this;
    }

    /**
     * line(), lines(), lineIf() and linesIf() all land here.
     *
     * @param  string|array<string>|Htmlable|Action  $line
     */
    public function with($line): static
    {
        if ($line instanceof Action) {
            return $this->action($line->text, $line->url);
        }

        $this->blocks[] = new Line($this->formatLine($line));

        return $this;
    }

    /** @param  list<string|Htmlable|null>  $items */
    public function bullets(array $items): static
    {
        $items = array_values(array_filter($items, self::prints(...)));

        if ($items !== []) {
            $this->blocks[] = new Bullets($items);
        }

        return $this;
    }

    /**
     * label => value rows, or Fact rows where two rows share a label. A value that prints nothing drops its row.
     *
     * @param  array<array-key, mixed>  $rows
     */
    public function facts(array $rows): static
    {
        // A list must hold Fact rows, so a list of bare values throws rather than printing 0, 1, … as labels.
        // (string): PHP turns a numeric key such as '2024' into an int.
        $facts = array_is_list($rows)
            ? array_map(static fn (Fact $fact): Fact => $fact, $rows)
            : Arr::map($rows, static fn (mixed $value, int|string $label): Fact => $value instanceof Fact ? $value : new Fact((string)$label, $value));
        $facts = array_values(array_filter($facts, static fn (Fact $fact): bool => self::prints($fact->value)));

        if ($facts !== []) {
            $this->blocks[] = new Facts($facts);
        }

        return $this;
    }

    /** A quoted block, under a bold $title if given. A string keeps its lines. */
    public function panel(string|Htmlable|null $text, ?Tone $tone = null, ?string $title = null): static
    {
        if (self::prints($text)) {
            $this->blocks[] = new Panel($text, $tone ?? $this->neutral, $title);
        }

        return $this;
    }

    /** The title of what follows it, smaller than heading(). */
    public function section(string $title): static
    {
        $this->blocks[] = new Section($title);

        return $this;
    }

    /** What the mail is about, such as an amount, in large letters. */
    public function figure(string $label, mixed $value): static
    {
        if (self::prints($value)) {
            $this->blocks[] = new Figure($label, $value, $this->neutral);
        }

        return $this;
    }

    /** A one-time code in large letters, to type or to copy. */
    public function code(#[SensitiveParameter] ?string $code): static
    {
        if (self::prints($code)) {
            $this->blocks[] = new Code($code, $this->neutral);
        }

        return $this;
    }

    /**
     * Rows under column headings. The first column names its row, the others end at the same edge, as numbers do. No rows,
     * no table.
     *
     * @param  array<string|Column>  $columns
     * @param  array<array<mixed>>  $rows  a cell for each column
     */
    public function table(array $columns, array $rows): static
    {
        if ($rows !== []) {
            $this->blocks[] = new Table(
                array_map(static fn (string|Column $column): Column => $column instanceof Column ? $column : new Column($column), array_values($columns)),
                array_map(array_values(...), array_values($rows)),
            );
        }

        return $this;
    }

    /** Follows the mail's tone unless $tone is given. Also sets actionText and actionUrl, where apps read a mail's link. */
    public function action($text, $url, ?Tone $tone = null): static
    {
        $this->blocks[] = new Button($text, $url, $tone);

        return parent::action($text, $url);
    }

    /** Signs with the site name unless $signature is given. */
    public function salutation($salutation, ?string $signature = null): static
    {
        $this->viewData['signature'] = $signature;

        return parent::salutation($salutation);
    }

    public function footnote(string|Htmlable $text): static
    {
        $this->viewData['footnote'] = $text;

        return $this;
    }

    /** Small print under the card, then the site name linked to $url. */
    public function footer(string|Htmlable $text, ?string $url = null): static
    {
        $this->viewData['footer'] = new Footer($text, $url ?? config()->string('app.url'));

        return $this;
    }

    /** Leaves the tone alone, so set it with tone(); call greeting() after this to word your own. */
    public function content(Content $content): static
    {
        $this->subject($content->subject)->heading($content->heading);

        if ($content->preheader !== null) {
            $this->preheader($content->preheader);
        }

        if ($content->greeting !== null) {
            $this->greeting($content->greeting);
        }

        foreach ($content->blocks as $block) {
            match (true) {
                $block instanceof ContentBlocks\Line       => $this->line($block->text),
                $block instanceof ContentBlocks\LinkedLine => $this->line(self::linkedLine($block)),
                $block instanceof ContentBlocks\Bullets    => $this->bullets($block->items),
                $block instanceof ContentBlocks\Facts      => $this->facts(array_map(self::fact(...), $block->rows)),
                $block instanceof ContentBlocks\Panel      => $this->panel($block->text),
                $block instanceof ContentBlocks\Links      => $this->bullets(array_map(self::link(...), $block->links)),
                $block instanceof ContentBlocks\Button     => $this->action($block->text, $block->url),
                $block instanceof ContentBlocks\Code       => $this->panel($block->code),
                // A block type newer than this release: its text, one line() each.
                default => $this->lines($block->lines()),
            };
        }

        return $this;
    }

    /** @return array<string, mixed> */
    public function data(): array
    {
        return [...parent::data(), 'blocks' => $this->blocks];
    }

    /**
     * First-strong isolates, for a value inside right-to-left copy. Marks, not <bdi>: a subject and the text part carry no
     * markup. Per line: nl2br's <br> ends an isolate. Never an href.
     */
    public static function isolate(string $text): string
    {
        if ($text === '' || ! locale_is_right_to_left(app()->getLocale())) {
            return $text;
        }

        $start = self::FIRST_STRONG_ISOLATE;
        $end = self::POP_DIRECTIONAL_ISOLATE;

        return $start . preg_replace('/\r\n?|\n/', "{$end}\n{$start}", $text) . $end;
    }

    private static function fact(ContentBlocks\Fact $fact): Fact
    {
        return new Fact($fact->label, $fact->value);
    }

    private static function link(ContentBlocks\Link $link): Htmlable
    {
        return new HtmlString('<a href="' . e($link->url) . '">' . e($link->text) . '</a>');
    }

    /** The sentence escaped, its link the one markup in it. */
    private static function linkedLine(ContentBlocks\LinkedLine $line): Htmlable
    {
        return new HtmlString(e($line->before) . self::link($line->link)->toHtml() . e($line->after));
    }

    /** @phpstan-assert-if-true !null $value */
    private static function prints(mixed $value): bool
    {
        return trim(e($value)) !== '';
    }
}
