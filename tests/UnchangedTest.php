<?php

declare(strict_types=1);

namespace MailFrame\Tests;

use Closure;
use Illuminate\Support\HtmlString;
use MailContent\Blocks\Button;
use MailContent\Blocks\Code;
use MailContent\Blocks\Fact as ContentFact;
use MailContent\Blocks\Facts;
use MailContent\Blocks\Line;
use MailContent\Blocks\Link;
use MailContent\Blocks\LinkedLine;
use MailContent\Blocks\Links;
use MailContent\Blocks\Panel;
use MailContent\Content;
use MailFrame\Blocks\Fact;
use MailFrame\Listeners\AddPlainTextPart;
use MailFrame\MailFrameServiceProvider;
use MailFrame\Message;
use MailFrame\Tests\Fixtures\Alert;
use MailFrame\Tests\Fixtures\MailTone;
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * The mail of a site that sets no layout, byte for byte as 0.14 wrote it to Fixtures/unchanged: a change here is one that
 * every such site sees, so it belongs in the README's Upgrading section.
 */
final class UnchangedTest extends TestCase
{
    private const string FILES = __DIR__ . '/Fixtures/unchanged/';

    private const string WALLET = '0x52908400098527886E0F7030069857D2E4169EE7';

    /** @return iterable<string, array{string, string, array<string, mixed>, Closure(Message): Message}> */
    public static function mails(): iterable
    {
        $everyKey = [
            'logo'       => 'img/logo-email.png',
            'logo_width' => 132,
            'colors'     => ['page' => '#f7f9fc', 'rule' => '#e7ecf5', 'heading' => '#132b50', 'text' => '#2b3a55', 'muted' => '#65738f', 'link' => '#474bff'],
        ];
        $someKeys = ['logo' => 'img/logo.png', 'colors' => ['page' => '#F7F7F7', 'heading' => '#454444']];

        yield 'every block' => ['every-block', 'en', [], self::everyBlock(...)];
        yield 'every block, right to left' => ['every-block-ar', 'ar', $everyKey, self::everyBlock(...)];
        yield 'no heading' => ['no-heading-fr', 'fr', $someKeys, static fn (Message $message): Message => $message->greeting('Bonjour')->line('Texte')->panel("un\ndeux")->action('Ouvrir', 'https://example.test/fr')];
        yield 'a line alone' => ['line', 'en', $everyKey, static fn (Message $message): Message => $message->line('Words')];
        yield 'package mail' => ['package', 'en', $someKeys, self::package(...)];
        yield 'package mail, right to left' => ['package-ar', 'ar', [], self::package(...)];
    }

    /**
     * @param  array<string, mixed>  $config
     * @param  Closure(Message): Message  $build
     */
    #[DataProvider('mails')]
    public function test_the_mail_of_a_site_that_sets_no_layout_stays_the_same(string $file, string $locale, array $config, Closure $build): void
    {
        config(['mail-frame' => $config]);
        new MailFrameServiceProvider($this->app)->register();
        app()->setLocale($locale);

        $html = $this->html($build($this->message()));

        $this->assertStringEqualsFile(self::FILES . $file . '.html', $html);
        $this->assertStringEqualsFile(self::FILES . $file . '.txt', new AddPlainTextPart()->convert($html));
    }

    private static function everyBlock(Message $message): Message
    {
        return $message
            ->subject('Subject & more')
            ->preheader('Preheader')
            ->heading('Heading <i>')
            ->greeting('Hello ' . Message::isolate('sam') . ',')
            ->line('First line')
            ->lines(['Second', new HtmlString('<a href="https://example.test/a">Third</a>')])
            ->bullets(['One', new HtmlString('<b>Two</b>')])
            ->facts(['Amount' => '$40.00', 'Address' => self::WALLET])
            ->facts([new Fact('Links', "https://example.test/1\nhttps://example.test/2"), new Fact('Count', 0)])
            ->facts(['Rechtsschutzversicherung' => '25. Dezember 2026'])
            ->panel("Quoted\ntwice")
            ->panel(new HtmlString('Owned <strong>markup</strong>'), MailTone::security)
            ->action('Go & pay', 'https://example.test/go?a=1&b=2')
            ->action('Report', 'https://example.test/report', MailTone::security)
            ->line('Last line')
            ->tone(MailTone::action)
            ->salutation('Thanks', 'The Acme team')
            ->footnote('Footnote')
            ->footer('Small print', 'https://example.test/home');
    }

    private static function package(Message $message): Message
    {
        return $message->content(new Content(
            mail: Alert::failed,
            subject: 'Subject',
            heading: 'Heading',
            blocks: [
                new Line('Line'),
                new LinkedLine('Before ', new Link('the link', 'https://example.test/link'), ' after'),
                new Facts([new ContentFact('Address', self::WALLET), new ContentFact('Code', 'ABC')]),
                new Panel("Panel\ntwo"),
                new Code('482913'),
                new Links([new Link('Held', 'https://example.test/held')]),
                new Button('Review', 'https://example.test/review'),
            ],
            greeting: 'Hi',
            preheader: 'Preheader',
        ));
    }
}
