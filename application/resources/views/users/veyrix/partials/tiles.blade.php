{{-- Number tiles: $tiles = [[icon, colour (cyan|blue|lime|red), label, value, small text (optional)], ...] --}}
<div class="vx-grid vx-grid-{{ count($tiles) }}">
    @foreach($tiles as $t)
        <div class="vx-tile">
            <div class="vx-tile-top"><span class="vx-ic vx-{{ $t[1] }}"><i class="ti ti-{{ $t[0] }}"></i></span></div>
            <div class="vx-label">{{ $t[2] }}</div>
            <div class="vx-value">{{ $t[3] }}</div>
            @if(($t[4] ?? '') !== '')<div class="vx-sub">{{ $t[4] }}</div>@endif
        </div>
    @endforeach
</div>
