<?php

declare(strict_types=1);

namespace MailFrame;

use Illuminate\Contracts\Support\Htmlable;

final readonly class Footer
{
    public function __construct(public string|Htmlable $text, public string $url) {}
}
