# laravel-mail-frame

One hand-tuned HTML frame for your notification mail: table layout, inline styles, Outlook and Gmail fixes, right-to-left
support, and a plain-text part on every message.

## Install

Needs PHP 8.4+, `ext-intl` and Laravel 13.10+.

```bash
composer require ismailnakkar/laravel-mail-frame
```

A listener gives every `Message` a plain-text part, unless it has its own text view. Your other mail is left alone.

## Usage

Give your mail its tones, as an enum of hex colours.

```php
use MailFrame\Tone;

enum MailTone implements Tone
{
    case routine;
    case security;

    public function accent(): string // the line across the card, and the button
    {
        return match ($this) {
            self::routine => '#2563eb',
            self::security => '#b91c1c',
        };
    }

    public function tint(): string // a panel's background
    {
        return match ($this) {
            self::routine => '#f5f6f8',
            self::security => '#fdeaec',
        };
    }

    public function border(): string // a panel's border
    {
        return match ($this) {
            self::routine => '#e5e7eb',
            self::security => '#e3939f',
        };
    }
}
```

Build a `MailFrame\Message` with your neutral tone, the one a mail uses until `tone()` changes it, and return it from
`toMail()`:

```php
use MailFrame\Message;

public function toMail(object $notifiable): Message
{
    return new Message(MailTone::routine)
        ->subject('Your withdrawal is on its way')
        ->preheader('$40.00 to your PayPal account.')
        ->heading('Withdrawal sent')
        ->greeting('Hello Pat,')
        ->line('We have sent your money.')
        ->facts(['Amount' => '$40.00', 'Method' => 'PayPal'])
        ->action('View withdrawals', route('withdrawals'))
        ->salutation('Thanks')
        ->footer('You received this because of activity on your account.');
}
```

The blocks, `line()`, `bullets()`, `facts()`, `figure()`, `code()`, `table()`, `section()`, `panel()` and `action()`, print
in the order you call them; everything else has a fixed place.

| Method                                      | Does                                                                                        |
|---------------------------------------------|---------------------------------------------------------------------------------------------|
| `tone($tone)`                               | Colours the buttons and, in the `classic` layout, the line across the card.                 |
| `preheader($text)`                          | Sets the line a client shows after the subject. Unset, it scrapes the body.                 |
| `heading($text)`                            | Prints the title of the card.                                                               |
| `greeting($text)`                           | Prints the opening line. Unset, nothing.                                                    |
| `line($text)`                               | Prints a paragraph. `lines()`, `lineIf()` and `linesIf()` work too.                         |
| `bullets($items)`                           | Prints a list.                                                                              |
| `facts($rows)`                              | Prints ruled label and value rows.                                                          |
| `figure($label, $value)`                    | Prints what the mail is about, such as an amount, in large letters under its label.         |
| `code($code)`                               | Prints a one-time code in large letters, as one text to select and copy.                    |
| `table($columns, $rows)`                    | Prints rows under column headings (see Tables).                                             |
| `section($title)`                           | Prints a title above the blocks that follow it.                                             |
| `panel($text, $tone = null, $title = null)` | Prints a quoted block that keeps its lines, in your neutral tone unless the call names one. |
| `action($text, $url, $tone = null)`         | Prints a button in the mail's tone unless the call names one, and its URL below the card.   |
| `salutation($text, $signature = null)`      | Signs off, then signs with `$signature` or `config('app.name')`. Unset, nothing.            |
| `footnote($text)`                           | Prints a note about this mail, below the card.                                              |
| `footer($text, $url = null)`                | Prints small print every mail shares, then the site name linked to `$url` or `app.url`.     |
| `look($look)`                               | Gives this mail a logo, colours or a frame of its own (see Look).                           |
| `content($content)`                         | Lays out a package's mail (see Package mail).                                               |

A panel's `$title` stands in bold above its text: `->panel($reason, MailTone::security, title: 'Why')`.

`facts()` takes a map, or a list of `MailFrame\Blocks\Fact` rows (`new Fact($label, $value)`) when two share a label.
A value prints as Blade would print it and keeps its lines. `facts()`, `bullets()`, `figure()`, `code()` and `panel()` drop
whatever prints nothing, and a `table()` without rows prints nothing, so a conditional value needs no branch.

`figure()` and `code()` stand on the tint of your neutral tone, whatever the mail's tone. A long value gets smaller letters,
so an amount up to `$1,234,567,890.00` or a code of 14 characters stays on one line of most phones. Use one of them in a
mail, or nothing stands out. The inbox and a phone's notifications show how a mail starts: with a `preheader()`, the code
stays out of there.

A word wider than its line, such as a wallet address or a URL, breaks, so it does not make the mail wider than a phone.
In `facts()` a word breaks only if it has 17 characters or more and does not fit beside the other column on a phone, so an
amount stays whole. Outlook on Windows ignores this.

The rest of `MailMessage` works: `subject()`, `from()`, `replyTo()`, `attach()` and so on. `text()` adds your own text
view and keeps the frame. What picks Laravel's template or colour does nothing (`level()`, `error()`, `success()`,
`theme()`, `template()`), so use `tone()`. `markdown()`, or `view()` with another view, leaves the frame behind, blocks
included.

### Tables

```php
use MailFrame\Blocks\Column;

->section('Your campaigns')
->table(
    ['Campaign', new Column('Views', hiddenOnPhone: true), 'Clicks', 'Spent'],
    [
        ['Autumn shoes', '120,430', '1,810', '$98.20'],
        ['Trail shoes', '48,210', '640', '$37.45'],
    ],
)
```

The first column names its row. The others end at the same edge, as numbers do. A cell prints as Blade would print it, and
a row needs a cell for each column, `null` for an empty one, or `table()` throws an `InvalidArgumentException`.

The first column gives up its room to the others, where a text of up to 16 characters stays on one line. A phone has room
for it and two columns of amounts. Give any other `hiddenOnPhone`, and only to what the reader can do without: it goes away
on a screen of 480 pixels or less, but not in an app that ignores media queries, such as Gmail with an address of another
provider, which then shows a mail that can be wider than the screen. The plain-text part has every column.

### One subclass for the site

Most sites want one subclass that sets the footer and the tone, so a notification only says what is new:

```php
class SiteMail extends Message
{
    public function __construct()
    {
        parent::__construct(MailTone::routine);

        $this->footer('You received this because you have an account.');
    }
}
```

## Look

The config says how the frame of every mail looks. `look()` changes it for one, such as the mail of one of two portals:

```php
use MailFrame\Colors;
use MailFrame\Layout;
use MailFrame\Look;

->look(new Look(
    logo: 'img/logo-email-green.png',
    layout: Layout::letterhead,
    colors: new Colors(page: '#eaf6f4', border: '#c9e8e3', link: '#0f766e', figure: '#134e4a'),
))
```

`Look` takes `logo`, `logoWidth`, `layout` and `colors`, and `Colors` the keys of `colors`. What you leave out is the
config's (see Configuration). Both are readonly, and their properties hold what applies, so `$look->colors->link` is the
colour for a link that you style yourself.

There are two layouts:

| `Layout`     | The logo                                | The mail's tone                          | The heading | The small print |
|--------------|-----------------------------------------|------------------------------------------|-------------|-----------------|
| `classic`    | Centred above the card.                 | A line across the card, and the buttons. | 20 pixels   | At the start.   |
| `letterhead` | At the start of the card, above a rule. | The buttons.                             | 23 pixels   | Centred.        |

Buttons, and the ground of panels, figures and codes, take their colours from the tones. For a button in the colour of the
portal, hand the constructor a neutral tone of that colour. A `Tone` can be a readonly class as well as an enum.

## Package mail

A package that sends mail through [laravel-mail-content](https://github.com/ismailnakkar/laravel-mail-content) hands
your template a `MailContent\Content`. `content()` lays it out, so one template serves every package:

```php
use Illuminate\Notifications\Messages\MailMessage;
use MailContent\Content;
use MailContent\Template;

final class SiteTemplate implements Template
{
    public function build(Content $content, object $notifiable): MailMessage
    {
        return new SiteMail()
            ->tone($content->error ? MailTone::security : MailTone::routine)
            ->content($content);
    }
}
```

Name it in each package's `notifications.template` config. `content()` sets the subject and heading, the preheader and
greeting when the content has them, then prints each block in order: a `Line` with `line()`, a `LinkedLine` with
`line()` and its link inside the sentence (only the link is markup), `Bullets` with `bullets()`, `Facts` with `facts()`,
a `Panel` with `panel()`, a `Code` with `code()`, `Links` as `bullets()` of links, and a `Button` with `action()`. A
block type newer than this release prints its `lines()`, each with `line()`. It leaves the tone alone, so set it as above.
To word your own greeting, call `greeting()` after `content()`.

## Escaping

A string is text. To print your own markup, pass an `Htmlable` to `line()`, `bullets()`, `facts()`, `panel()`, `footnote()`
or `footer()`, as the value of `figure()` or as a cell of `table()`. It prints as given, so escape anything in it that you
did not write:

```php
use Illuminate\Support\HtmlString;

->panel(new HtmlString('Read <a href="' . e($url) . '">the full report</a>.'))
```

## Right to left

The frame follows the language the mail is rendered in: Laravel sets it from the notification's `locale()`, or from
`preferredLocale()` on a notifiable that implements `HasLocalePreference`. An Arabic, Hebrew or Persian mail gets
`dir="rtl"`, and fact values, figures, the cells of a table, panels and a button's URL keep their own order. A code reads left
to right, with no mark that copying it would pick up. The logo of a `letterhead` stands at the right.

An `Htmlable` fact, figure, cell or panel is marked as a whole, so keep its markup inline, with `<span>`, `<strong>` and
`<br>`. A `<div>` puts each mark on a line of its own, which adds a blank line above and below it.

Use `Message::isolate()` for a value you put inside a right-to-left sentence, such as a name in a greeting. Call it in
`toMail()`, where the language is set. It returns the text unchanged in a left-to-right language.

```php
->greeting(__('Hello :name,', ['name' => Message::isolate($notifiable->name)]))
```

## Configuration

```bash
php artisan vendor:publish --tag=mail-frame-config
```

Set only the keys you change.

| Key              | Default           | Meaning                                                                                                     |
|------------------|-------------------|-------------------------------------------------------------------------------------------------------------|
| `logo`           | `null`            | A public PNG path, passed to `asset()`. `null` prints `config('app.name')`.                                 |
| `logo_width`     | `120`             | In pixels.                                                                                                  |
| `layout`         | `Layout::classic` | `classic` or `letterhead` (see Look).                                                                       |
| `colors.page`    | `#f5f6f8`         | Behind the card.                                                                                            |
| `colors.rule`    | `#e5e7eb`         | The rules in the card, such as those between facts.                                                         |
| `colors.heading` | `#111827`         | The site name, the heading, section titles, fact values, table cells after the first column and panel text. |
| `colors.text`    | `#374151`         | The body.                                                                                                   |
| `colors.muted`   | `#69717f`         | Fact labels, table headings and everything below the card.                                                  |
| `colors.link`    | `#2563eb`         | Links in the body.                                                                                          |
| `colors.border`  | `null`            | The card's border. `null` follows `colors.rule`.                                                            |
| `colors.figure`  | `null`            | A figure and a code. `null` follows `colors.heading`.                                                       |

Use a PNG on an opaque background for the logo: Outlook 2016 and older cannot show SVG, and a transparent PNG inverts in
dark mode.

To change the markup itself, copy a view of the package to the same place below `resources/views/vendor/mail-frame/`:
`layouts/classic.blade.php` or `layouts/letterhead.blade.php` for the logo, the card and the heading, one of `blocks/`, such
as `facts.blade.php`, or `email.blade.php` for the page around them. You then own the copy: a package update no longer
reaches it.

## Translations

The line below the card that gives a button's URL, and what joins a fact's label to its value in the plain-text part,
ship in English, French, Spanish and Arabic. To change them or add a language, set `trouble-clicking` and
`fact-separator` in `lang/vendor/mail-frame/{locale}/email.php`. The `:action` placeholder is the button's label.
`trouble-clicking` can have a form for a mail with one button and one for a mail with more:

```php
'trouble-clicking' => '{1} Button not working? Open this address:|[2,*] ":action" not working? Open this address:',
```

A language with no file reads `app.fallback_locale`, and a region code such as `ar_SA` does not read `ar`. If the fallback
has no file either, the button's line prints its key, so add one; a fact falls back to `: `.

## API

- `MailFrame\Message`: the builder above, a `MailMessage`. `Message::isolate(string $text): string` marks a value for
  right-to-left copy with `Message::FIRST_STRONG_ISOLATE` and `Message::POP_DIRECTIONAL_ISOLATE`, the marks the view
  uses too, and `$message->blocks` lists the body blocks in call order.
- `Message::content(MailContent\Content $content): static` lays out a package's mail (see Package mail).
- `MailFrame\Look`, `MailFrame\Layout` and `MailFrame\Colors`: the frame of one mail, for `look()` (see Look).
- `MailFrame\Tone`: the interface your tones implement: `accent()`, `tint()` and `border()`, each a hex colour.
- `MailFrame\Blocks\Block`: the interface of a body block, one readonly class per type (see Testing). Its `type` is a
  `MailFrame\BlockType` case: `line`, `bullets`, `facts`, `panel`, `action`, `section`, `figure`, `code` or `table`.
- `MailFrame\Blocks\Fact`: a fact row, `new Fact($label, $value)`, for `facts()` when two rows share a label.
- `MailFrame\Blocks\Column`: a column of `table()`, `new Column($heading, hiddenOnPhone: true)`.
- The view `mail-frame::email`, which reads the footer as a `MailFrame\Footer` with `text` and `url`, its layouts
  `mail-frame::layouts.{layout}` and its block partials `mail-frame::blocks.{type}`; the config file `mail-frame` (publish
  tag `mail-frame-config`) and the translation file `mail-frame::email`.

Anything else, such as the listener that makes the text part, is internal and may change in any release.

## Testing

`Mail::fake()` records nothing for a notification, and neither it nor `Notification::fake()` makes the text part. To read
it, use the array mailer:

```php
config(['mail.default' => 'array']);

$user->notify(new WithdrawalSent);

$text = Mail::mailer()->getSymfonyTransport()->messages()->sole()->getOriginalMessage()->getTextBody();
```

For `$mail = (new WithdrawalSent)->toMail($user)`, `$mail->viewData` holds the `tone` and, once set, the `look`,
`heading`, `preheader` and `footnote`, and `$mail->blocks` the body blocks: one readonly object each, from `MailFrame\Blocks`.

| Class     | `type`               | Other properties                                            |
|-----------|----------------------|-------------------------------------------------------------|
| `Line`    | `BlockType::line`    | `text`                                                      |
| `Bullets` | `BlockType::bullets` | `items`                                                     |
| `Facts`   | `BlockType::facts`   | `rows`, a list of `Fact`, each with a `label` and a `value` |
| `Panel`   | `BlockType::panel`   | `text`, `tone`, `title` (`null` without one)                |
| `Button`  | `BlockType::action`  | `text`, `url`, `tone` (`null` follows the mail's)           |
| `Section` | `BlockType::section` | `title`                                                     |
| `Figure`  | `BlockType::figure`  | `label`, `value`, `tone`                                    |
| `Code`    | `BlockType::code`    | `code`, `tone`                                              |
| `Table`   | `BlockType::table`   | `columns`, a list of `Column`, and `rows`, a list of lists  |

```php
$this->assertSame([BlockType::line, BlockType::facts, BlockType::action], array_column($mail->blocks, 'type'));
$this->assertSame(['type' => BlockType::line, 'text' => 'We have sent your money.'], get_object_vars($mail->blocks[0]));
$this->assertSame('$40.00', array_column($mail->blocks[1]->rows, 'value', 'label')['Amount']);
```

## Upgrading

### From 0.14

Nothing to change in code. The `Code` of a package's mail (`content()`) stands in large letters now, as one printed with
`code()`, where it was a panel with letters of the usual size.

- A test that looks for the code of such a mail in a `Panel` finds it in a `Code`.
- The view that prints it is `blocks/code.blade.php`, which came with 0.13. Without a copy of your own there is nothing to do.

### From 0.13

A mail looks as before, but its frame is one choice, `layout`, in place of three switches, and each layout has a view of its
own. If you set none of the switches and copied no view, there is nothing to change. Outlook now keeps the room below
`facts()` and `panel()` in every mail, where the next line used to stand right against them.

- The config keys `logo_in_card`, `tone_line` and `small_print_centered` are gone, and so are `logoInCard`, `toneLine` and
  `smallPrintCentered` of `Look`. All three the other way round from their defaults is `Layout::letterhead`; the defaults are
  `Layout::classic`. To mix them, copy the view of a layout.
- A copied `email.blade.php`, `blocks/facts.blade.php` or `blocks/panel.blade.php` of 0.13 reads `$look->logoInCard`. Take the
  package's view again.

### From 0.12

Nothing to change in code: a mail that uses nothing new keeps its HTML and its text byte for byte. New are `look()`,
`section()`, `figure()`, `code()`, `table()`, a third argument of `panel()` for a title, and the config keys `logo_in_card`,
`tone_line`, `small_print_centered`, `colors.border` and `colors.figure`.

- A subclass of `Message` with a method of one of these names needs a signature that fits: `section(string $title): static`,
  `figure(string $label, mixed $value): static`, `code(?string $code): static`,
  `table(array $columns, array $rows): static`, `look(Look $look): static`. One that overrides `panel()` takes its third
  argument.
- A test that compares `get_object_vars()` of a `Panel` sees its `title`.
- A `match` over `BlockType` without a `default` needs the new cases.
- A copied `email.blade.php` goes on working, but knows nothing of `look()`, of a column that goes away on a phone and of
  what keeps a `code()` out of the line in the inbox. Take the package's view again to use them, and the same for a copied
  `blocks/panel.blade.php` and its title.
- A `trouble-clicking` text of your own with a `|` in it is now read as forms for one button and for more.

### From 0.11

Nothing to change in code. A long word breaks now where it used to widen the mail. If you copied `email.blade.php`, add
`word-wrap:anywhere; word-break:break-word;` to the style of its outer table and the `.mail-label` rule to its
`<style>`, as in the package's view, and update a copied `blocks/facts.blade.php` with it: without its part, amounts can
break too. Update any test of yours that pins the old styles.

### From 0.10

Nothing to change in code. 0.11 requires Laravel 13.10 or newer.

### From 0.9

0.10 requires `ismailnakkar/laravel-mail-content` `^2.0`, where a mail's enum says who it is for: update it together
with the packages that send you mail through it. A template that read `$content->audience` reads
`$content->mail->audience()`. Nothing else changes.

### From 0.8

`facts()` no longer takes `['label' => …, 'value' => …]` arrays, in a list or as a map entry; either throws a
`TypeError` now. Pass `MailFrame\Blocks\Fact` rows, `new Fact('Link', $one)`, instead. A map of label => value is
unchanged, and a map entry may be a `Fact`. If you copied the view to `resources/views/vendor/mail-frame`, the footer
is now a `MailFrame\Footer`: read `$footer->text` and `$footer->url`, not `$footer['text']` and `$footer['url']`. Each
block prints from its own partial under `blocks/` now, so a copied `email.blade.php` keeps the markup it holds.
`BlockType` is a pure enum now: `->value`, `from()` and `tryFrom()` are gone, so compare cases.

### From 0.7

0.8 requires `ismailnakkar/laravel-mail-content` `^1.3`. Nothing else changes: `content()` prints a `LinkedLine` as one
paragraph with its link inside it, where 0.7 printed its `lines()`, the link's text followed by its URL in angle
brackets. The text part prints the link as `text <url>` in its place, as for any link.

### From 0.6

0.7 requires `ismailnakkar/laravel-mail-content` `^1.0`, which Composer installs with it. Nothing else changes: add
`content()` to your template when a package you use sends its mail through laravel-mail-content.

### From 0.5

`Message::$blocks` holds readonly objects from `MailFrame\Blocks` (see Testing), not arrays. Read `$block->text`, not
`$block['text']`, and the same for `items`, `rows`, `url` and `tone`; a fact row is a `Fact`, so `$row->label` and
`$row->value`. `type` is still the `BlockType` case, as a property, so `array_column($mail->blocks, 'type')`,
`array_column($facts->rows, 'value', 'label')` and a collection's `where()` and `pluck()` keep working. A closure typed
`fn (array $block)` throws a `TypeError` now: type it `MailFrame\Blocks\Block`. A test that compared blocks or fact rows
with arrays keeps its arrays and compares `array_map(get_object_vars(...), $mail->blocks)`, or the same over `->rows`:
`type` comes first, as its key did. In that list a facts block's `rows` stay `Fact` objects, so compare them apart, over
`->rows`. A fact whose label was a numeric map key, such as `'2024'`, keeps it as a string, not the int PHP made of it.
A fact's label is a string or an `Htmlable`, and a button's label a string or `null` and its URL a string: anything else
throws a `TypeError` where it used to print. If you copied the view to `resources/views/vendor/mail-frame`, make the
same changes there.

### From 0.4

A block's `type` in `Message::$blocks` is the `MailFrame\BlockType` case, not its string: compare it with
`BlockType::action`, not `'action'` or `BlockType::action->value`. Update any test of yours that reads it.

### From 0.3

The plain-text part prints a fact as `Amount: $1.00` on one line, not the label and value on two. The separator ships in
English, French, Spanish and Arabic, and another language gets `: ` unless you add `fact-separator` to its file (see
Translations). Update any test of yours that pins the old text.

### From 0.2

The URL under a button moved below the card, into a line that says what to do with it, as Laravel's own mail does. The
line ships in English, French, Spanish and Arabic: if you send another language, add its file (see Translations). Update
any test of yours that pins the old markup.

### From 0.1

The `mail-frame-views` publish tag is gone. A file at `resources/views/vendor/mail-frame/email.blade.php` still overrides
the frame, so copy it there by hand if you need your own.

The logo is centred, and the plain-text part prints a button's URL once. Update any test of yours that pins either.

## Licence

MIT.
