<?php

declare(strict_types=1);

namespace MailFrame\Tests\Fixtures;

use MailContent\Audience;
use MailContent\Mail;

/** A sending package's enum of its mails. */
enum Alert implements Mail
{
    case failed;

    public function audience(): Audience
    {
        return Audience::member;
    }
}
