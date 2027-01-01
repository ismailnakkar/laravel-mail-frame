@use('MailFrame\Message')
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px;">
    <tr><td style="padding:14px 18px; font-family:{!! $font !!}; background:{{ $block->tone->tint() }}; border:1px solid {{ $block->tone->border() }}; border-radius:10px; font-size:15px; line-height:1.55; color:{{ $colors['heading'] }};">{!! $block->title === null ? '' : '<strong>'.e(Message::isolate($block->title)).'</strong><br />' !!}{!! $lines($block->text) !!}</td></tr>
</table>
{{-- Outlook ignores a table's margin. --}}
<!--[if mso]><p style="margin:0; font-size:12px; line-height:20px;">&nbsp;</p><![endif]-->
