<?php

declare(strict_types=1);

namespace MailFrame\Tests;

use Illuminate\Support\HtmlString;
use MailFrame\Blocks\Fact;
use MailFrame\FactColumns;
use PHPUnit\Framework\Attributes\DataProvider;

final class FactColumnsTest extends TestCase
{
    private const string WALLET = '0x52908400098527886E0F7030069857D2E4169EE7';

    /** @return iterable<string, array{mixed, bool}> */
    public static function values(): iterable
    {
        yield 'a wallet address' => [self::WALLET, true];
        yield 'an email address in a sentence' => ['Sent to publisher@somecompany.com today', true];
        yield 'an email address that fits' => ['Sent to someone@example.test today', false];
        yield 'an amount' => ['$12,345,678.90', false];
        yield 'an amount with no-break spaces that fits' => ["Rp\u{A0}1.234.567.890,00", false];
        yield 'words joined by no-break spaces' => ["one\u{A0}two\u{A0}three\u{A0}four\u{A0}five\u{A0}six", true];
        yield 'a long sentence' => ['The bank could not find the account.', false];
        yield 'short lines' => ["one\ntwo\r\nthree\tfour five six seven", false];
        yield 'Chinese has no spaces' => ['银行找不到该账户，请检查号码后再试一次，谢谢您的配合与理解。', false];
        yield 'Thai has no spaces' => ['ธนาคารไม่พบบัญชีนี้กรุณาตรวจสอบหมายเลขอีกครั้ง', false];
        yield 'a compound word with soft hyphens' => ["Rechts\u{AD}schutz\u{AD}versicherungs\u{AD}gesellschaft", false];
        yield 'Arabic counts characters, not bytes' => ['المستخدمينالمستخدمين', false];
        yield 'escaped characters count once' => ['"Tom"&"Jerry"&"Tom"', false];
        yield 'markup is no text' => [new HtmlString('<a href="https://example.test/a/long/address">Open</a>'), false];
        yield 'a line break in markup ends a word' => [new HtmlString('12 Main Street<br />Springfield-on-Sea'), false];
        yield 'a long word across markup' => [new HtmlString('0x5290840009852<b>7886E0F7030069857</b>'), true];
        yield 'a number' => [42, false];
        yield 'nothing' => [null, false];
    }

    #[DataProvider('values')]
    public function test_only_a_word_that_cannot_fit_a_phone_may_break(mixed $value, bool $breaks): void
    {
        $this->assertSame($breaks, new FactColumns([new Fact('Amount', $value)])->breaks($value));
    }

    public function test_a_word_too_long_beside_one_row_may_break_in_all(): void
    {
        $columns = new FactColumns([new Fact('Datum', 'Rechtsschutzversicherung'), new Fact('Verfügbares Guthaben', '12,00 €')]);

        $this->assertTrue($columns->breaks('Rechtsschutzversicherung'));
        $this->assertFalse($columns->breaks('12,00 €'));
    }

    /** @return iterable<string, array{string, string, string}> */
    public static function widths(): iterable
    {
        yield 'everyday words' => ['Verwendungszweck', '$12,345,678.90', '40%'];
        yield 'a longer word that fits' => ['Amount', 'someone@example.test', '40%'];
        yield 'a long value takes the room' => ['Wallet', self::WALLET, '28%'];
        yield 'a long label takes the room' => ['Rechtsschutzversicherung', '25. Dezember 2026', '190px'];
        yield 'both share it' => [self::WALLET, self::WALLET, '40%'];
    }

    #[DataProvider('widths')]
    public function test_the_side_with_the_long_word_gets_the_room(string $label, string $value, string $width): void
    {
        $this->assertSame($width, new FactColumns([new Fact($label, $value)])->labelWidth);
    }
}
