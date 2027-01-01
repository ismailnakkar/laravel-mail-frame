<?php

declare(strict_types=1);

namespace MailFrame;

/** The colours of a Look, each a hex literal. One that is not given is the config's. */
final readonly class Colors
{
    public string $page;

    public string $rule;

    public string $border;

    public string $heading;

    public string $text;

    public string $muted;

    public string $link;

    public string $figure;

    /**
     * @param  string|null  $page  behind the card
     * @param  string|null  $rule  the rules inside the card
     * @param  string|null  $border  the card's border; the config's null follows $rule
     * @param  string|null  $heading  titles, fact values, table cells after the first column and panel text
     * @param  string|null  $text  the body
     * @param  string|null  $muted  labels, table headings and everything below the card
     * @param  string|null  $link  links in the body
     * @param  string|null  $figure  a figure and a code; the config's null follows $heading
     */
    public function __construct(
        ?string $page = null,
        ?string $rule = null,
        ?string $border = null,
        ?string $heading = null,
        ?string $text = null,
        ?string $muted = null,
        ?string $link = null,
        ?string $figure = null,
    ) {
        $this->page = $page ?? config()->string('mail-frame.colors.page');
        $this->rule = $rule ?? config()->string('mail-frame.colors.rule');
        $this->border = $border ?? config('mail-frame.colors.border') ?? $this->rule;
        $this->heading = $heading ?? config()->string('mail-frame.colors.heading');
        $this->text = $text ?? config()->string('mail-frame.colors.text');
        $this->muted = $muted ?? config()->string('mail-frame.colors.muted');
        $this->link = $link ?? config()->string('mail-frame.colors.link');
        $this->figure = $figure ?? config('mail-frame.colors.figure') ?? $this->heading;
    }
}
