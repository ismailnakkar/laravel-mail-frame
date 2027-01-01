@use('MailFrame\Message')
{{-- $align: where its lines stand. --}}
@if ($footnote || $buttons || $footer)
    <tr>
        <td align="{{ $align }}" style="padding:22px 8px 0; text-align:{{ $align }}; font-family:{!! $font !!}; font-size:12.5px; line-height:1.6; color:{{ $colors['muted'] }};">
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
