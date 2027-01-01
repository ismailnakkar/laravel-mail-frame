@use('MailFrame\TextWidth')
@php $size = new TextWidth($block->value)->fontSize(room: 214, character: 0.6, smallest: 18, largest: 34); @endphp
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px;">
    <tr><td style="padding:16px 18px; font-family:{!! $font !!}; background:{{ $block->tone->tint() }}; border-radius:12px; font-size:15px; line-height:1.5; color:{{ $colors['text'] }};"><p style="margin:0;">{{ $block->label }}</p><p class="mail-figure" style="margin:0; font-size:{{ $size }}px; line-height:1.2; font-weight:700; {{ $rtl ? '' : 'letter-spacing:-0.5px; ' }}color:{{ $colors['figure'] ?? $colors['heading'] }}; font-variant-numeric:tabular-nums;">{!! $lines($block->value) !!}</p></td></tr>
</table>
{{-- Outlook ignores a table's margin. --}}
<!--[if mso]><p style="margin:0; font-size:12px; line-height:20px;">&nbsp;</p><![endif]-->
