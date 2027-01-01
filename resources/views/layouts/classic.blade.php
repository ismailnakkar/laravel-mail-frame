{{-- The logo centred above the card, and a line in the mail's tone across the card. --}}
@php
    // On the first cell of the card, and a cell border: a 3px row would scale the radius down.
    $toneLine = "border-top:3px solid {$tone->accent()}; border-radius:13px 13px 0 0; ";
@endphp
<tr>
    {{-- Both: Outlook ignores display:block and centres from the cell, everything else needs the margins. --}}
    <td align="center" style="padding:0 4px 18px; font-family:{!! $font !!}; font-size:17px; font-weight:700; color:{{ $colors['heading'] }};">
        @include('mail-frame::parts.logo', ['margin' => '0 auto'])
    </td>
</tr>
<tr>
    <td style="background:#ffffff; border:1px solid {{ $colors['border'] }}; border-radius:14px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            @if ($heading)
                <tr>
                    <td class="mail-pad mail-head" style="{{ $toneLine }}padding:30px 32px 0;"><h1 style="margin:0; font-family:{!! $font !!}; font-size:20px; line-height:1.35; font-weight:700; {{ $rtl ? '' : 'letter-spacing:-0.01em; ' }}color:{{ $colors['heading'] }};">{{ $heading }}</h1></td>
                </tr>
            @endif
            <tr>
                <td class="mail-pad mail-body" style="{{ $heading ? 'padding:14px' : "{$toneLine}padding:30px" }} 32px 30px; font-family:{!! $font !!}; font-size:15px; line-height:1.65; color:{{ $colors['text'] }};">
                    @include('mail-frame::parts.body')
                </td>
            </tr>
        </table>
    </td>
</tr>
@include('mail-frame::parts.small-print', ['align' => $start])
