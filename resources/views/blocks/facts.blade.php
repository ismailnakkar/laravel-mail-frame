{{-- Inline: a global border-collapse loses the card's rounded corners. --}}
<table width="100%" cellpadding="0" cellspacing="0" border="0" style="margin:0 0 20px; border-collapse:collapse;">
    @foreach ($block->rows as $row)
        @php $rule = "border-top:1px solid {$colors['rule']};".($loop->last ? " border-bottom:1px solid {$colors['rule']};" : ''); @endphp
        <tr><th scope="row" align="{{ $start }}" style="width:40%; padding:9px 0; font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:400; text-align:{{ $start }}; color:{{ $colors['muted'] }};">{{ $row->label }}</th><td align="{{ $end }}" style="padding:9px 0; font-family:{!! $font !!}; font-size:15px; line-height:1.65; {{ $rule }} font-weight:600; text-align:{{ $end }}; color:{{ $colors['heading'] }}; font-variant-numeric:tabular-nums;">{!! $lines($row->value) !!}</td></tr>
    @endforeach
</table>
