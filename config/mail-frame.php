<?php

declare(strict_types=1);

return [

    // A public PNG path, passed to asset(). Null prints the site name. Not SVG: Outlook 2016 and older cannot show it.
    'logo' => null,

    'logo_width' => 120,

    // True: at the start of the card, above a rule. False: centred above the card.
    'logo_in_card' => false,

    // The line across the card in the mail's tone.
    'tone_line' => true,

    // Everything below the card.
    'small_print_centered' => false,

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
