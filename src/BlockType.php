<?php

declare(strict_types=1);

namespace MailFrame;

/** What a body block in Message::$blocks prints: the block's `type` is the case. */
enum BlockType
{
    case line;
    case bullets;
    case facts;
    case panel;
    case action;
    case section;
    case figure;
    case code;
    case table;

    public function view(): string
    {
        return match ($this) {
            self::line    => 'mail-frame::blocks.line',
            self::bullets => 'mail-frame::blocks.bullets',
            self::facts   => 'mail-frame::blocks.facts',
            self::panel   => 'mail-frame::blocks.panel',
            self::action  => 'mail-frame::blocks.action',
            self::section => 'mail-frame::blocks.section',
            self::figure  => 'mail-frame::blocks.figure',
            self::code    => 'mail-frame::blocks.code',
            self::table   => 'mail-frame::blocks.table',
        };
    }
}
