@if ($greeting)
    <p style="margin:0 0 16px;">{{ $greeting }}</p>
@endif

@foreach ($blocks as $block)
    @include($block->type->view(), ['block' => $block])
@endforeach

@if ($salutation)
    <p style="margin:0 0 16px;">{{ $salutation }}<br />{{ $signature ?? $site }}</p>
@endif
