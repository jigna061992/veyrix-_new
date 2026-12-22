{{-- Blockchain transaction link: $tx = hash or null --}}
@php $txBase = (string) config('veyrix.chain.explorer_tx_url', ''); $txShort = $tx ? substr($tx, 0, 8).'…'.substr($tx, -6) : ''; @endphp
@if($tx && $txBase !== '')
    <a class="vx-link vx-tx" href="{{ $txBase.$tx }}" target="_blank" rel="noopener" title="{{ $tx }}">{{ $txShort }} <i class="ti ti-external-link"></i></a>
@elseif($tx)
    <span class="vx-tx" title="{{ $tx }}">{{ $txShort }}</span>
@else
    <span class="vx-dim">—</span>
@endif
