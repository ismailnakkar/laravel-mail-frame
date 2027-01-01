{{-- The logo at the start of the card, above a rule, with a larger heading and the small print centred. --}}
<tr>
    <td style="background:#ffffff; border:1px solid {{ $colors['border'] }}; border-radius:14px;">
        <table role="presentation" width="100%" cellpadding="0" cellspacing="0" border="0">
            <tr>
                <td class="mail-pad" align="{{ $start }}" style="padding:20px 32px; border-bottom:1px solid {{ $colors['rule'] }}; text-align:{{ $start }}; font-family:{!! $font !!}; font-size:17px; line-height:1.35; font-weight:700; color:{{ $colors['heading'] }};">
                    @include('mail-frame::parts.logo', ['margin' => $rtl ? '0 0 0 auto' : '0 auto 0 0'])
                </td>
            </tr>
            @if ($heading)
                <tr>
                    <td class="mail-pad mail-head" style="padding:30px 32px 0;"><h1 style="margin:0; font-family:{!! $font !!}; font-size:23px; line-height:1.35; font-weight:700; {{ $rtl ? '' : 'letter-spacing:-0.01em; ' }}color:{{ $colors['heading'] }};">{{ $heading }}</h1></td>
                </tr>
            @endif
            <tr>
                <td class="mail-pad mail-body" style="padding:{{ $heading ? '14px' : '30px' }} 32px 30px; font-family:{!! $font !!}; font-size:15px; line-height:1.65; color:{{ $colors['text'] }};">
                    @include('mail-frame::parts.body')
                </td>
            </tr>
        </table>
    </td>
</tr>
@include('mail-frame::parts.small-print', ['align' => 'center'])
