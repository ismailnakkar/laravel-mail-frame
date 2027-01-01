{{-- $margin: where the picture stands in its cell. --}}
@if ($look->logo)
    <img src="{{ asset($look->logo) }}" alt="{{ $site }}" width="{{ $look->logoWidth }}" style="display:block; width:{{ $look->logoWidth }}px; height:auto; margin:{{ $margin }}; border:0;" />
@else
    {{ $site }}
@endif
