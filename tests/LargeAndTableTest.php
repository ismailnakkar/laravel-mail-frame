<?php

declare(strict_types=1);

namespace MailFrame\Tests;

use Illuminate\Support\HtmlString;
use InvalidArgumentException;
use MailFrame\Blocks\Code;
use MailFrame\Blocks\Column;
use MailFrame\Blocks\Figure;
use MailFrame\Blocks\Panel;
use MailFrame\Blocks\Section;
use MailFrame\Blocks\Table;
use MailFrame\BlockType;
use MailFrame\Listeners\AddPlainTextPart;
use MailFrame\Message;
use MailFrame\Tests\Fixtures\MailTone;
use PHPUnit\Framework\Attributes\DataProvider;
use ReflectionMethod;
use SensitiveParameter;

/** section(), figure(), code(), table() and a panel's title. */
final class LargeAndTableTest extends TestCase
{
    private const string WALLET = '0x52908400098527886E0F7030069857D2E4169EE7';

    public function test_each_is_a_value_object_in_call_order(): void
    {
        $message = $this->message()
            ->tone(MailTone::security)
            ->section('One')
            ->figure('Two', '$2.00')
            ->code('333333')
            ->table(['x' => 'Four', 'y' => new Column('Five', hiddenOnPhone: true)], ['a' => ['x' => 4, 'y' => 5]])
            ->panel('Seven', MailTone::action, 'Six');

        $this->assertEquals([
            new Section('One'),
            new Figure('Two', '$2.00', MailTone::routine),
            new Code('333333', MailTone::routine),
            new Table([new Column('Four'), new Column('Five', true)], [[4, 5]]),
            new Panel('Seven', MailTone::action, 'Six'),
        ], $message->blocks);
        $this->assertSame([BlockType::section, BlockType::figure, BlockType::code, BlockType::table, BlockType::panel], array_column($message->blocks, 'type'));
    }

    public function test_what_prints_nothing_adds_nothing(): void
    {
        $message = $this->message()->figure('Amount', null)->figure('Amount', ' ')->code(null)->code(' ')->table(['A'], [])->panel(null, title: 'Why');

        $this->assertSame([], $message->blocks);
        $this->assertCount(1, $this->message()->figure('Clicks', 0)->blocks);
    }

    public function test_strings_are_text_and_an_htmlable_is_markup(): void
    {
        $html = $this->html($this->message()
            ->section('<i>x</i>')->figure('<i>x</i>', '<i>x</i>')->code('<i>x</i>')->table(['<i>x</i>', new Column('<i>x</i>')], [['<i>x</i>', '<i>x</i>']])->panel('<i>x</i>', title: '<i>x</i>'));

        $this->assertStringNotContainsString('<i>', $html);
        $this->assertSame(10, substr_count($html, '&lt;i&gt;x&lt;/i&gt;'));

        $html = $this->html($this->message()->figure('A', new HtmlString('<b>1</b>'))->table(['A', 'B'], [[new HtmlString('<b>2</b>'), new HtmlString('<b>3</b>')]]));

        foreach ([1, 2, 3] as $number) {
            $this->assertStringContainsString("<b>{$number}</b>", $html);
        }
    }

    public function test_a_section_is_a_heading_of_the_second_level_with_room_above_unless_it_comes_first(): void
    {
        $this->assertMatchesRegularExpression('~<h2 style="margin:0 0 10px;[^>]*>First</h2>~', $this->html($this->message()->section('First')));
        $this->assertMatchesRegularExpression('~<h2 style="margin:24px 0 10px;[^>]*>Later</h2>~', $this->html($this->message()->line('Words')->section('Later')));
        $this->assertMatchesRegularExpression('~<h2 style="margin:24px 0 10px;[^>]*>Later</h2>~', $this->html($this->message()->greeting('Hi')->section('Later')));
    }

    public function test_a_figure_and_a_code_stand_on_the_neutral_tint_whatever_the_mails_tone(): void
    {
        $html = $this->html($this->message()->tone(MailTone::security)->figure('Amount', '$1.00')->code('123456'));

        $this->assertSame(2, substr_count($html, 'background:#f2f6fd; border-radius:12px;'));
    }

    /** @return iterable<string, array{string, int}> */
    public static function figures(): iterable
    {
        yield 'an everyday amount' => ['$182.40', 34];
        yield 'a large amount' => ['$12,345,678.90', 25];
        yield 'an amount with no-break spaces' => ["Rp\u{A0}1.234.567.890.123,00", 18];
        yield 'words wrap' => ['Autumn running shoes', 34];
        yield 'a wallet address breaks' => [self::WALLET, 18];
    }

    #[DataProvider('figures')]
    public function test_a_figure_gets_smaller_until_it_fits_a_phone(string $value, int $size): void
    {
        $this->assertMatchesRegularExpression('~<p class="mail-figure" style="margin:0; font-size:' . $size . 'px;[^>]*>' . preg_quote($value, '~') . '</p>~u', $this->html($this->message()->figure('Label', $value)));
    }

    /** @return iterable<string, array{string, int}> */
    public static function codes(): iterable
    {
        yield 'six digits' => ['482913', 32];
        yield 'eight characters' => ['ABCD1234', 31];
        yield 'a recovery code' => ['k3J9-slkdj-29fjs', 16];
    }

    #[DataProvider('codes')]
    public function test_a_code_is_one_text_that_fits_a_phone(string $code, int $size): void
    {
        $this->assertMatchesRegularExpression('~<td dir="ltr" align="center" [^>]*font-size:' . $size . 'px;[^>]*>' . $code . '</td>~', $this->html($this->message()->code(" {$code}\n")));
    }

    public function test_a_code_right_to_left_has_no_marks_to_copy(): void
    {
        app()->setLocale('ar');

        $html = $this->html($this->message()->code('AB-12'));

        $this->assertStringContainsString('>AB-12</td>', $html);
        $this->assertStringNotContainsString("\u{2068}", $html);
    }

    public function test_a_code_stays_out_of_the_line_in_the_inbox(): void
    {
        $shown = fn (Message $message): string => html_entity_decode(strip_tags(explode('</head>', $this->html($message->preheader('It works for 15 minutes.')->heading('Your code')))[1]), ENT_QUOTES | ENT_HTML5);

        $this->assertGreaterThan(300, mb_strpos($shown($this->message()->code('482913')), '482913') - mb_strpos($shown($this->message()->code('482913')), 'It works'));
        $this->assertStringNotContainsString("\u{34F}", $shown($this->message()->line('482913')), 'Only a code needs it.');
    }

    public function test_the_filler_of_the_inbox_stays_out_of_the_text_part(): void
    {
        $this->assertSame("Acme\n\n482913\n", new AddPlainTextPart()->convert($this->html($this->message()->preheader('It works for 15 minutes.')->code('482913'))));
    }

    public function test_a_code_stays_out_of_a_stack_trace(): void
    {
        foreach ([[Message::class, 'code'], [Code::class, '__construct']] as [$class, $method]) {
            $this->assertCount(1, new ReflectionMethod($class, $method)->getParameters()[0]->getAttributes(SensitiveParameter::class), $class);
        }
    }

    public function test_numbers_end_at_the_same_edge_in_both_directions(): void
    {
        foreach (['en' => ['left', 'right', '9px 0 9px 12px'], 'ar' => ['right', 'left', '9px 12px 9px 0']] as $locale => [$start, $end, $padding]) {
            app()->setLocale($locale);

            $html = $this->html($this->message()->table(['Campaign', 'Clicks'], [['Shoes', 640]]));

            $this->assertMatchesRegularExpression('~<th class="mail-cell" scope="col" align="' . $start . '"[^>]* text-align:' . $start . ';[^>]*>Campaign</th><th class="mail-cell" scope="col" align="' . $end . '"[^>]* text-align:' . $end . ';[^>]*>Clicks</th>~', $html);
            $this->assertMatchesRegularExpression('~<th class="mail-cell" scope="row" align="' . $start . '"[^>]*>\W*Shoes\W*</th><td class="mail-cell" align="' . $end . '" valign="top" style="padding:' . $padding . ';[^>]* text-align:' . $end . ';[^>]*>\W*640\W*</td>~u', $html);
        }
    }

    public function test_only_the_last_row_closes_the_table_with_a_rule(): void
    {
        $html = $this->html($this->message()->table(['A', 'B'], [[1, 2], [3, 4], [5, 6]]));

        $this->assertSame(6, substr_count($html, 'border-top:1px solid'));
        $this->assertSame(2, substr_count($html, 'border-bottom:1px solid'));
    }

    public function test_a_column_can_go_away_on_a_phone(): void
    {
        $html = $this->html($this->message()->table(['Campaign', new Column('Views', hiddenOnPhone: true), 'Spent'], [['Shoes', '120,430', '$98.20']]));

        $this->assertMatchesRegularExpression('~\(max-width: 480px\) \{[^@]*\.mail-wide \{ display: none !important; \}~', $html);
        $this->assertMatchesRegularExpression('~<th class="mail-cell mail-wide"[^>]*>Views</th>~', $html);
        $this->assertMatchesRegularExpression('~<td class="mail-cell mail-wide"[^>]*>120,430</td>~', $html);
        $this->assertSame(2, substr_count($html, 'class="mail-cell mail-wide"'));

        $this->assertStringNotContainsString('mail-wide', $this->html($this->message()->table(['Campaign', 'Spent'], [['Shoes', '$98.20']])));
    }

    public function test_amounts_and_dates_stay_on_one_line_and_long_words_break(): void
    {
        $html = $this->html($this->message()->table(['Website', 'Value'], [[self::WALLET, 'Dec 21, 2026'], ['a.test', 'a sentence of everyday words'], ['b.test', self::WALLET]]));

        $this->assertMatchesRegularExpression('~<td [^>]*white-space:nowrap; [^>]*>Dec 21, 2026</td>~', $html);
        $this->assertMatchesRegularExpression('~<td [^>]*word-wrap:normal; word-break:normal; [^>]*>a sentence of everyday words</td>~', $html);
        $this->assertMatchesRegularExpression('~<td [^>]*style="padding:9px 0 9px 12px; font-family[^>]*>' . self::WALLET . '</td>~', $html);
        $this->assertMatchesRegularExpression('~<th [^>]*scope="row"[^>]*style="padding:9px 0 9px; font-family[^>]*>' . self::WALLET . '</th>~', $html);
    }

    public function test_an_empty_cell_keeps_its_place(): void
    {
        $this->assertMatchesRegularExpression('~<td class="mail-cell"[^>]*></td><td class="mail-cell"[^>]*>3</td>~', $this->html($this->message()->table(['A', 'B', 'C'], [['1', null, '3']])));
    }

    public function test_a_row_with_too_few_or_too_many_cells_fails_loudly(): void
    {
        $this->expectExceptionObject(new InvalidArgumentException('Row 1 has 1 cells for 2 columns.'));

        $this->message()->table(['A', 'B'], [['1', '2'], ['3']]);
    }

    public function test_a_panel_has_a_bold_title_above_its_text(): void
    {
        $this->assertStringContainsString("><strong>Why</strong><br />One<br />\ntwo</td>", $this->html($this->message()->panel("One\ntwo", title: 'Why')));
    }

    public function test_a_title_right_to_left_keeps_its_marks_at_the_end_of_a_name(): void
    {
        app()->setLocale('ar');

        $this->assertStringContainsString("<strong>\u{2068}Summer sale!\u{2069}</strong>", $this->html($this->message()->panel('Words', title: 'Summer sale!')));
    }

    public function test_they_read_well_as_text(): void
    {
        $message = $this->message()
            ->heading('Head')
            ->figure('Spent this week', '$135.65')
            ->code('482913')
            ->section('Your campaigns')
            ->table(['Campaign', new Column('Views', hiddenOnPhone: true), 'Spent'], [['Autumn shoes', '120,430', '$98.20'], ['Trail shoes', null, '$37.45']])
            ->table(['Only'], [['one'], ['two']])
            ->facts(['To' => 'PayPal'])
            ->panel('No content yet.', title: 'Why');

        $this->assertSame(<<<'TEXT'
            Acme

            Head

            Spent this week: $135.65

            482913

            Your campaigns

            Campaign | Views | Spent
            Autumn shoes | 120,430 | $98.20
            Trail shoes | | $37.45

            Only
            one
            two

            To: PayPal

            Why
            No content yet.

            TEXT, new AddPlainTextPart()->convert($this->html($message)));
    }

    public function test_right_to_left_text_isolates_a_value_and_not_a_code(): void
    {
        app()->setLocale('ar');

        $text = new AddPlainTextPart()->convert($this->html($this->message()->figure('المبلغ', '$1.00')->code('AB-12')->table(['الحملة', 'النقرات'], [['Shoes', 640]])));

        $this->assertStringContainsString("المبلغ: \u{2068}$1.00\u{2069}\n", $text);
        $this->assertStringContainsString("\nAB-12\n", $text);
        $this->assertStringContainsString("الحملة | النقرات\n\u{2068}Shoes\u{2069} | \u{2068}640\u{2069}\n", $text);
    }
}
