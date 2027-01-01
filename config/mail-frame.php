<?php

declare(strict_types=1);

use MailFrame\Layout;

return [

    // A public PNG path, passed to asset(). Null prints the site name. Not SVG: Outlook 2016 and older cannot show it.
    'logo' => null,

    'logo_width' => 120,

    // classic: the logo above the card. letterhead: the logo in the card, above a rule.
    'layout' => Layout::classic,

    // Hex literals, as in Tone. The card itself stays white.
    'colors' => [
        'page'    => '#f5f6f8',
        'rule'    => '#e5e7eb',
        'heading' => '#111827',
        'text'    => '#374151',
        'muted'   => '#69717f',
        'link'    => '#2563eb',
        'border'  => null, // the card's; null follows rule
        'figure'  => null, // a figure and a code; null follows heading
    ],

];
