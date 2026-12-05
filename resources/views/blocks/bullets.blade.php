<ul style="margin:0 0 16px; margin-{{ $start }}:20px; padding:0;">
    @foreach ($block->items as $item)
        <li style="margin:0 0 6px;">{{ $item }}</li>
    @endforeach
</ul>
