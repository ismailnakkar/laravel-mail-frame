<?php

declare(strict_types=1);

namespace MailFrame\Tests;

use MailFrame\Colors;
use MailFrame\Layout;
use MailFrame\Look;
use MailFrame\Message;
use MailFrame\Tests\Fixtures\MailTone;
use PHPUnit\Framework\Attributes\DataProvider;

final class LookTest extends TestCase
{
    public function test_what_a_look_leaves_out_is_the_configs(): void
    {
        config([
            'mail-frame.logo'        => 'img/logo.png',
            'mail-frame.logo_width'  => '98',
            'mail-frame.layout'      => Layout::letterhead,
            'mail-frame.colors.page' => '#a00001',
        ]);

        $look = new Look(logo: 'img/green.png', colors: new Colors(link: '#a00006'));

        $this->assertSame(
            ['img/green.png', 98, Layout::letterhead, '#a00001', '#a00006', '#374151'],
            [$look->logo, $look->logoWidth, $look->layout, $look->colors->page, $look->colors->link, $look->colors->text],
        );
    }

    public function test_the_cards_border_follows_the_rules_and_a_figure_the_heading_until_they_have_a_colour(): void
    {
        $colors = new Colors(rule: '#a00002', heading: '#a00003');

        $this->assertSame(['#a00002', '#a00003'], [$colors->border, $colors->figure]);

        config(['mail-frame.colors.border' => '#a00007', 'mail-frame.colors.figure' => '#a00008']);

        $this->assertSame(['#a00007', '#a00008'], [new Colors(rule: '#a00002')->border, new Colors(heading: '#a00003')->figure]);
    }

    public function test_a_look_changes_its_own_mail_only(): void
    {
        $look = new Look(logo: 'img/green.png', logoWidth: 98, layout: Layout::letterhead, colors: new Colors(page: '#a00001', border: '#a00007'));

        $changed = $this->html($this->message()->look($look)->heading('Head')->footer('Small'));
        $other = $this->html($this->message()->heading('Head')->footer('Small'));

        $this->assertStringContainsString('img/green.png', $changed);
        $this->assertStringContainsString('width:98px;', $changed);
        $this->assertStringContainsString('background: #a00001;', $changed);
        $this->assertStringContainsString('<td style="background:#ffffff; border:1px solid #a00007;', $changed);
        $this->assertStringNotContainsString('green', $other);
        $this->assertStringNotContainsString('#a0000', $other);
    }

    public function test_the_config_gives_every_mail_a_layout(): void
    {
        config(['mail-frame.layout' => Layout::letterhead]);

        $html = $this->html($this->message()->heading('Head')->footer('Small'));

        $this->assertStringContainsString('border-bottom:1px solid #e5e7eb; text-align:left;', $html);
        $this->assertStringNotContainsString('border-top:3px solid', $html);
        $this->assertStringContainsString('<td align="center" style="padding:22px 8px 0; text-align:center;', $html);
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function directions(): iterable
    {
        yield 'left to right' => ['en', 'left', '0 auto 0 0'];
        yield 'right to left' => ['ar', 'right', '0 0 0 auto'];
    }

    #[DataProvider('directions')]
    public function test_the_logo_of_a_letterhead_stands_where_a_line_starts(string $locale, string $start, string $margin): void
    {
        app()->setLocale($locale);

        $html = $this->html($this->message()->look(new Look(logo: 'img/logo.png', layout: Layout::letterhead))->heading('Head'));

        $this->assertStringContainsString('<td class="mail-pad" align="' . $start . '" style="', $html);
        $this->assertStringContainsString("text-align:{$start};", $html);
        $this->assertStringContainsString("margin:{$margin}; border:0;\" />", $html);
        $this->assertSame(1, substr_count($html, '<img '));
        $this->assertLessThan(strpos($html, '<img '), strpos($html, 'background:#ffffff;'), 'Inside the card.');
        $this->assertLessThan(strpos($html, '<h1 '), strpos($html, '<img '));
    }

    public function test_a_letterhead_with_no_logo_prints_the_site_name(): void
    {
        $html = $this->html($this->message()->look(new Look(layout: Layout::letterhead))->line('Words'));

        $this->assertStringNotContainsString('<img', $html);
        $this->assertMatchesRegularExpression('~font-weight:700; color:#111827;">\s*Acme\s*</td>~', $html);
        $this->assertSame(1, preg_match_all('~>\s*Acme\s*<~', substr($html, (int)strpos($html, '<body'))), 'Once, not above the card too.');
    }

    public function test_the_tone_of_a_letterhead_is_in_its_buttons_only(): void
    {
        foreach ([$this->message()->heading('Head'), $this->message()->line('Words')] as $message) {
            $html = $this->html($message->tone(MailTone::security)->look(new Look(layout: Layout::letterhead))->action('Go', 'https://example.test'));

            $this->assertStringNotContainsString('border-top:3px solid', $html);
            $this->assertStringContainsString('bgcolor="#b91c33"', $html);
        }
    }

    public function test_a_mail_can_have_the_classic_layout_where_the_site_has_another(): void
    {
        config(['mail-frame.layout' => Layout::letterhead]);

        $html = $this->html($this->message()->look(new Look(layout: Layout::classic))->heading('Head'));

        $this->assertStringContainsString('border-top:3px solid', $html);
        $this->assertStringContainsString('font-size:20px;', $html);
    }

    public function test_the_layout_survives_a_cached_config(): void
    {
        $cached = eval('return ' . var_export(config('mail-frame'), true) . ';');

        $this->assertSame(Layout::classic, $cached['layout']);
    }

    public function test_a_look_colours_every_part(): void
    {
        $colors = new Colors('#a00001', '#a00002', '#a00003', '#a00004', '#a00005', '#a00006', '#a00007', '#a00008');

        $html = $this->html($this->message()->look(new Look(layout: Layout::letterhead, colors: $colors))
            ->preheader('P')->heading('H')->facts(['A' => '1'])->section('S')->figure('F', '1')->code('C')->table(['A', 'B'], [['1', '2']])
            ->panel('Q', title: 'T')->action('Go', 'https://example.test')->footnote('N')->footer('F', 'https://example.test'));

        preg_match_all('/#[0-9a-f]{6}\b/i', $html, $found);

        $this->assertSame([], array_values(array_diff($found[0], [...get_object_vars($colors), MailTone::routine->accent(), MailTone::routine->tint(), MailTone::routine->border(), '#ffffff'])));
        $this->assertSame([], array_values(array_diff(get_object_vars($colors), $found[0])), 'Each is used.');
    }

    public function test_a_look_can_be_set_at_any_time_and_replaced(): void
    {
        $message = $this->message()->look(new Look(logo: 'img/one.png'))->line('Words')->look(new Look(logo: 'img/two.png'));

        $this->assertInstanceOf(Message::class, $message);
        $this->assertStringContainsString('img/two.png', $this->html($message));
        $this->assertStringNotContainsString('img/one.png', $this->html($message));
    }
}
