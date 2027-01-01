<?php

declare(strict_types=1);

namespace MailFrame;

/** How the frame of one mail looks, for look(). What is not given is the config's, which is how every other mail looks. */
final readonly class Look
{
    public ?string $logo;

    public int $logoWidth;

    public Layout $layout;

    /**
     * @param  string|null  $logo  a public PNG path, passed to asset()
     * @param  int|null  $logoWidth  in pixels
     */
    public function __construct(
        ?string $logo = null,
        ?int $logoWidth = null,
        ?Layout $layout = null,
        public Colors $colors = new Colors,
    ) {
        $this->logo = $logo ?? config('mail-frame.logo');
        $this->logoWidth = $logoWidth ?? (int)config('mail-frame.logo_width');
        $this->layout = $layout ?? config('mail-frame.layout');
    }
}
