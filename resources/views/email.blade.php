@use('Illuminate\Contracts\Support\Htmlable')
@use('MailFrame\Blocks\Block')
@use('MailFrame\Blocks\Button')
@use('MailFrame\Blocks\Code')
@use('MailFrame\Blocks\Table')
@use('MailFrame\Look')
@use('MailFrame\Message')
@php
    $preheader ??= null;
    $heading ??= null;
    $footnote ??= null;
    $footer ??= null;

    $look ??= new Look;

    $site = config('app.name');
    $colors = get_object_vars($look->colors);
    $lang = str_replace('_', '-', app()->getLocale());
    $rtl = locale_is_right_to_left($lang);
    $dir = $rtl ? 'rtl' : 'ltr';
    // Outlook reads neither align="start" nor text-align:start.
    [$start, $end] = $rtl ? ['right', 'left'] : ['left', 'right'];
    $font = "-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif";
    [$fsi, $pdi] = $rtl ? [Message::FIRST_STRONG_ISOLATE, Message::POP_DIRECTIONAL_ISOLATE] : ['', ''];
    // A cell border: a 3px row would scale the radius down.
    $toneLine = $look->toneLine ? "border-top:3px solid {$tone->accent()}; border-radius:13px 13px 0 0;" : '';
    // On the first row of the card.
    [$logoLine, $toneLine] = $look->logoInCard ? [$toneLine, ''] : ['', $toneLine];
    $buttons = array_filter($blocks, static fn (Block $block): bool => $block instanceof Button);
    $hidesOnPhone = array_any($blocks, static fn (Block $block): bool => $block instanceof Table && $block->hidesOnPhone());
    // A client fills a short preview line from the body: characters that nobody sees keep a code out of it.
    $filler = array_any($blocks, static fn (Block $block): bool => $block instanceof Code) ? str_repeat('&#847;&zwnj;&nbsp;', 100) : '';
    $lines = static fn (mixed $value): string => $value instanceof Htmlable ? $fsi.$value->toHtml().$pdi : nl2br(Message::isolate(trim(e($value))));
@endphp
<!DOCTYPE html PUBLIC "-//W3C//DTD XHTML 1.0 Transitional//EN" "http://www.w3.org/TR/xhtml1/DTD/xhtml1-transitional.dtd">
<html xmlns="http://www.w3.org/1999/xhtml" lang="{{ $lang }}" dir="{{ $dir }}">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    {{-- Stops Apple Mail and the Gmail apps repainting the card dark; Outlook ignores it. --}}
    <meta name="color-scheme" content="light only" />
    <meta name="supported-color-schemes" content="light" />
    <title>{{ $subject ?: $site }}</title>
    <style type="text/css">
        :root { color-scheme: light; supported-color-schemes: light; }
        body { margin: 0 !important; padding: 0 !important; width: 100% !important; background: {{ $colors['page'] }}; }
        img { border: 0; line-height: 100%; outline: none; text-decoration: none; -ms-interpolation-mode: bicubic; }
        a { color: {{ $colors['link'] }}; }
        .mail-body > :last-child { margin-bottom: 0 !important; }
        @media only screen and (max-width: 480px) {
            .mail-pad { padding-left: 22px !important; padding-right: 22px !important; }
            .mail-head { padding-top: 24px !important; }
            .mail-body { padding-bottom: 24px !important; }
            .mail-label { width: 23% !important; }
@if ($hidesOnPhone)
            .mail-wide { display: none !important; }
@endif
        }
    </style>
</head>
<body dir="{{ $dir }}" style="margin:0; padding:0; width:100%; background:{{ $colors['page'] }};">
@if ($preheader)
    <div style="display:none; mso-hide:all; font-size:1px; color:{{ $colors['page'] }}; line-height:1px; max-height:0; max-width:0; opacity:0; overflow:hidden;">{{ $preheader }}{!! $filler !!}</div>
@endif
{{-- lang and dir again on the outer table: Gmail drops the attributes of <html> and <body>. --}}
{{-- A word wider than its line, such as a wallet address, breaks: every cell inherits it. Two properties, as Gmail ignores --}}
{{-- the first and Yahoo the second. word-wrap is the old name of overflow-wrap, which neither supports. --}}
<table role="presentation" lang="{{ $lang }}" width="100%" cellpadding="0" cellspacing="0" border="0" dir="{{ $dir }}" style="background:{{ $colors['page'] }}; word-wrap:anywhere; word-break:break-word;">
    <tr>
        <td align="center" style="padding:32px 12px 36px;">
            {{-- Outlook ignores max-width: this table fixes the column at 600px. --}}
            <!--[if mso]><table role="presentation" width="600" align="center" cellpadding="0" cellspacing="0" border="0"><tr><td><![endif]-->
            <table role="presentation" width="100%" align="center" cellpadding="0" cellspacing="0" border="0" style="width:100%; max-width:600px;">
@if (! $look->logoInCard)
                <tr>
                    {{-- Both: Outlook ignores display:block and centres from the cell, everything else needs the margins. --}}
                    <td align="center" style="padding:0 4px 18px; font-family:{!! $font !!}; font-size:17px; font-weight:700; color:{{ $colors['heading'] }};">
                        @if ($look->logo)
                            @include('mail-frame::logo', ['margin' => '0 auto'])
                        @else
                            {{ $site }}
                        @endif
                    </td>
                </tr>
@endif
                <tr>
                    <td style="background:#ffffff; border:1px solid {{ $colors['border'] }}; border-radius:14px;">
                        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
@if ($look->logoInCard)
                            <tr>
                                <td class="mail-pad" align="{{ $start }}" style="{{ $logoLine }} padding:20px 32px; border-bottom:1px solid {{ $colors['rule'] }}; text-align:{{ $start }}; font-family:{!! $font !!}; font-size:17px; line-height:1.35; font-weight:700; color:{{ $colors['heading'] }};">
                                    @if ($look->logo)
                                        @include('mail-frame::logo', ['margin' => $rtl ? '0 0 0 auto' : '0 auto 0 0'])
                                    @else
                                        {{ $site }}
                                    @endif
                                </td>
                            </tr>
@endif
                            @if ($heading)
                                <tr>
                                    <td class="mail-pad mail-head" style="{{ $toneLine }} padding:30px 32px 0;"><h1 style="margin:0; font-family:{!! $font !!}; font-size:{{ $look->logoInCard ? '23px' : '20px' }}; line-height:1.35; font-weight:700; {{ $rtl ? '' : 'letter-spacing:-0.01em; ' }}color:{{ $colors['heading'] }};">{{ $heading }}</h1></td>
                                </tr>
                            @endif
                            <tr>
                                <td class="mail-pad mail-body" style="{{ $heading ? 'padding:14px' : "{$toneLine} padding:30px" }} 32px 30px; font-family:{!! $font !!}; font-size:15px; line-height:1.65; color:{{ $colors['text'] }};">
                                    @if ($greeting)
                                        <p style="margin:0 0 16px;">{{ $greeting }}</p>
                                    @endif

                                    @foreach ($blocks as $block)
                                        @include($block->type->view(), ['block' => $block])
                                    @endforeach

                                    @if ($salutation)
                                        <p style="margin:0 0 16px;">{{ $salutation }}<br />{{ $signature ?? $site }}</p>
                                    @endif
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                @if ($footnote || $buttons || $footer)
                    <tr>
                        <td {!! $look->smallPrintCentered ? 'align="center" ' : '' !!}style="padding:22px 8px 0; {{ $look->smallPrintCentered ? 'text-align:center; ' : '' }}font-family:{!! $font !!}; font-size:12.5px; line-height:1.6; color:{{ $colors['muted'] }};">
                            @if ($footnote)
                                <div style="margin:0 0 8px;">{{ $footnote }}</div>
                            @endif
                            @foreach ($buttons as $button)
                                {{-- For clients that strip the button. Marks outside the link, so its label stays its URL. The text part drops mail-url: it has the URL on the button's line. --}}
                                <p class="mail-url" style="margin:0 0 8px;">{{ trans_choice('mail-frame::email.trouble-clicking', count($buttons), ['action' => Message::isolate((string) $button->text)]) }}<br />{{ $fsi }}<a href="{{ $button->url }}" style="word-break:break-all; color:{{ $colors['muted'] }};">{{ $button->url }}</a>{{ $pdi }}</p>
                            @endforeach
                            @if ($footer)
                                {{ $footer->text }}<br />
                                <a href="{{ $footer->url }}" style="color:{{ $colors['muted'] }};">{{ $site }}</a>
                            @endif
                        </td>
                    </tr>
                @endif
            </table>
            <!--[if mso]></td></tr></table><![endif]-->
        </td>
    </tr>
</table>
</body>
</html>
