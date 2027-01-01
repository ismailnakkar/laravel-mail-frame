<?php

declare(strict_types=1);

namespace MailFrame;

/** How the frame is laid out, each in a view of its own. The logo and the colours are a site's own, whatever the layout. */
enum Layout
{
    case classic;

    case letterhead;

    public function view(): string
    {
        return match ($this) {
            self::classic    => 'mail-frame::layouts.classic',
            self::letterhead => 'mail-frame::layouts.letterhead',
        };
    }
}
