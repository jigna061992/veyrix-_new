{{-- Page heading: $icon, $title, $sub (optional), $chip (optional text), $chipIcon, $chipOn (true = green, false = amber) --}}
<div class="vx-sec-head">
    <div class="vx-sec-title">
        <span class="vx-sec-ic"><i class="ti ti-{{ $icon }}"></i></span>
        <div>
            <h1 class="vx-sec-name">{{ $title }}</h1>
            @if(($sub ?? '') !== '')<div class="vx-sec-sub">{{ $sub }}</div>@endif
        </div>
    </div>
    @if(($chip ?? '') !== '')
        <span class="vx-chip {{ isset($chipOn) ? ($chipOn ? 'is-on' : 'is-off') : '' }}"><i class="ti ti-{{ $chipIcon ?? 'check' }}"></i> {{ $chip }}</span>
    @endif
</div>
