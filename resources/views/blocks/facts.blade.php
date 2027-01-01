@use('MailFrame\FactColumns')
@php
    $columns = new FactColumns($block->rows);
    $whole = static fn (mixed $text): string => $columns->breaks($text) ? '' : 'word-wrap:normal; word-break:normal; ';
@endphp
{{-- Inline: a global border-collapse loses the card's rounded corners. --}}
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px; border-collapse:collapse;">
    @foreach ($block->rows as $row)
        @php $rule = "border-top:1px solid {$colors['rule']};".($loop->last ? " border-bottom:1px solid {$colors['rule']};" : ''); @endphp
        <tr><th scope="row"{!! $columns->narrowLabels ? ' class="mail-label"' : '' !!} align="{{ $start }}" style="width:{{ $columns->labelWidth }}; padding:9px 0; {{ $whole($row->label) }}font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:400; text-align:{{ $start }}; color:{{ $colors['muted'] }};">{{ $row->label }}</th><td align="{{ $end }}" style="padding:9px 0; {{ $whole($row->value) }}font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:600; text-align:{{ $end }}; color:{{ $colors['heading'] }}; font-variant-numeric:tabular-nums;">{!! $lines($row->value) !!}</td></tr>
    @endforeach
</table>
@if ($look->logoInCard ?? false)
{{-- Outlook ignores a table's margin. Only in this look: every other mail keeps its HTML. An email.blade.php copied before 0.13 has no $look. --}}
<!--[if mso]><p style="margin:0; font-size:12px; line-height:20px;">&nbsp;</p><![endif]-->
@endif
