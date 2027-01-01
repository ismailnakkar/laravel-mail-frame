@use('MailFrame\TextWidth')
@php
    $class = static fn (int $index): string => $block->columns[$index]->hiddenOnPhone ? 'mail-cell mail-wide' : 'mail-cell';
    $padding = static fn (int $index, int $above): string => match (true) {
        $index === 0 => "{$above}px 0 9px",
        $rtl => "{$above}px 12px 9px 0",
        default => "{$above}px 0 9px 12px",
    };
    // Any word of the first column may break, so it gives up what the others need. In those only a long word may.
    $whole = static fn (mixed $text): string => new TextWidth($text)->hasLongWord() ? '' : 'word-wrap:normal; word-break:normal; ';
    $oneLine = static fn (mixed $text): string => new TextWidth($text)->isLong() ? $whole($text) : 'white-space:nowrap; ';
@endphp
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px; border-collapse:collapse;">
    <tr>@foreach ($block->columns as $index => $column)<th class="{{ $class($index) }}" scope="col" align="{{ $index === 0 ? $start : $end }}" valign="bottom" style="padding:{{ $padding($index, 0) }}; {{ $whole($column->heading) }}font-family:{!! $font !!}; font-size:13px; line-height:1.4; font-weight:400; text-align:{{ $index === 0 ? $start : $end }}; color:{{ $colors['muted'] }};">{{ $column->heading }}</th>@endforeach</tr>
    @foreach ($block->rows as $cells)
        @php $rule = "border-top:1px solid {$colors['rule']};".($loop->last ? " border-bottom:1px solid {$colors['rule']};" : ''); @endphp
        <tr><th class="{{ $class(0) }}" scope="row" align="{{ $start }}" valign="top" style="padding:{{ $padding(0, 9) }}; font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:400; text-align:{{ $start }}; color:{{ $colors['text'] }};">{!! $lines($cells[0]) !!}</th>@foreach (array_slice($cells, 1, preserve_keys: true) as $index => $cell)<td class="{{ $class($index) }}" align="{{ $end }}" valign="top" style="padding:{{ $padding($index, 9) }}; {{ $oneLine($cell) }}font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:600; text-align:{{ $end }}; color:{{ $colors['heading'] }}; font-variant-numeric:tabular-nums;">{!! $lines($cell) !!}</td>@endforeach</tr>
    @endforeach
</table>
{{-- Outlook ignores a table's margin. --}}
<!--[if mso]><p style="margin:0; font-size:12px; line-height:20px;">&nbsp;</p><![endif]-->
