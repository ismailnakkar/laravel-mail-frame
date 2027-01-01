<?php

declare(strict_types=1);

namespace MailFrame\Tests;

use MailFrame\Blocks\Column;

/** An app can copy email.blade.php, and an update leaves the copy as it is: the blocks of today print in the frame of 0.12. */
final class CopiedViewTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        view()->prependNamespace('mail-frame', __DIR__ . '/Fixtures/copied-0.12');
    }

    public function test_every_block_prints_in_a_frame_that_was_copied_before_look(): void
    {
        $html = $this->html($this->message()
            ->line('A line')
            ->bullets(['A bullet'])
            ->facts(['A label' => 'A value'])
            ->section('A section')
            ->figure('An amount', '$40.00')
            ->code('482913')
            ->table(['Campaign', new Column('Views', hiddenOnPhone: true)], [['Shoes', '120']])
            ->panel('A reason', title: 'Why')
            ->action('Open', 'https://example.test/open'));

        foreach (['A line', 'A bullet', 'A value', 'A section', '$40.00', '482913', 'Shoes', 'A reason', 'https://example.test/open'] as $text) {
            $this->assertStringContainsString($text, $html);
        }
        $this->assertDoesNotMatchRegularExpression('/color:\s*;/', $html);
    }
}
