<?php

declare(strict_types=1);

namespace MailFrame;

/** How the frame of one mail looks, for look(). What is not given is the config's, which is how every other mail looks. */
final readonly class Look
{
    public ?string $logo;

    public int $logoWidth;

    public bool $logoInCard;

    public bool $toneLine;

    public bool $smallPrintCentered;

    /**
     * @param  string|null  $logo  a public PNG path, passed to asset()
     * @param  int|null  $logoWidth  in pixels
     * @param  bool|null  $logoInCard  at the start of the card, above a rule; else centred above the card
     * @param  bool|null  $toneLine  the line across the card in the mail's tone
     * @param  bool|null  $smallPrintCentered  everything below the card
     */
    public function __construct(
        ?string $logo = null,
        ?int $logoWidth = null,
        ?bool $logoInCard = null,
        ?bool $toneLine = null,
        ?bool $smallPrintCentered = null,
        public Colors $colors = new Colors,
    ) {
        $this->logo = $logo ?? config('mail-frame.logo');
        $this->logoWidth = $logoWidth ?? (int)config('mail-frame.logo_width');
        $this->logoInCard = $logoInCard ?? config()->boolean('mail-frame.logo_in_card');
        $this->toneLine = $toneLine ?? config()->boolean('mail-frame.tone_line');
        $this->smallPrintCentered = $smallPrintCentered ?? config()->boolean('mail-frame.small_print_centered');
    }
}
