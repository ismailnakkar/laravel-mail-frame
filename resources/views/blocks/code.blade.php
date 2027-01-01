@use('MailFrame\TextWidth')
@php
    $size = new TextWidth($block->code)->fontSize(room: 218, character: 0.86, smallest: 16, largest: 32);
    // In pixels: Outlook draws an em too small. It follows the last character too, so the other side gets as much.
    $spacing = (int) round($size * 0.18);
@endphp
{{-- dir, not isolates, which copying the code would pick up. --}}
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:4px 0 20px;">
    <tr><td dir="ltr" align="center" style="padding:20px 12px 20px {{ 12 + $spacing }}px; font-family:{!! $font !!}; background:{{ $block->tone->tint() }}; border-radius:12px; text-align:center; font-size:{{ $size }}px; line-height:1.25; font-weight:700; letter-spacing:{{ $spacing }}px; color:{{ $colors['figure'] ?? $colors['heading'] }};">{{ trim($block->code) }}</td></tr>
</table>
{{-- Outlook ignores a table's margin. --}}
<!--[if mso]><p style="margin:0; font-size:12px; line-height:20px;">&nbsp;</p><![endif]-->
