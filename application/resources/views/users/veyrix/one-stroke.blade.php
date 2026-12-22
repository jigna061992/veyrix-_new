@extends('users.master')

@php
    $total = (float) $bundle['total'];
    $cap = $record ? (float) $record->cap : $total * $capMultiplier;
    $earned = $record ? (float) $record->earned : 0;
    $short = max(0, $total - $mockBalance);
    $chainMode = $chainMode ?? false;
    $walletMode = $demoMode || $chainMode;
    $estimate = $activeMembers > 0 ? $todayPool / ($activeMembers + ($record ? 0 : 1)) : $todayPool;
    $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.');
@endphp

@section('extra')
@include('users.veyrix.partials.styles')
<style>
    .vx-os-slots { display: grid; grid-template-columns: repeat(7, minmax(0, 1fr)); gap: .5rem; margin-bottom: 1rem; }
    @media (max-width: 767.98px) { .vx-os-slots { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    .vx-os-slot { text-align: center; padding: .7rem .4rem; border-radius: 12px; background: rgba(8, 21, 47, .6); border: 1px solid rgba(56, 189, 248, .25); }
    .vx-os-slot span { display: block; color: #9bdfff; font-size: .7rem; font-weight: 800; text-transform: uppercase; }
    .vx-os-slot b { color: #fff; font-size: 1.1rem; }
    .vx-os-slot.is-on { border-color: rgba(0, 217, 154, .5); background: rgba(0, 217, 154, .1); }
    .vx-os-total { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem; }
    .vx-os-total .big { color: #fff; font-size: 2rem; font-weight: 800; }
</style>
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'bolt', 'title' => 'One Stroke Reward', 'sub' => $fmtPct($percent).'% of daily turnover, until you earn '.$fmtPct($capMultiplier).'x',
            'chip' => $record ? ($record->status === 'completed' ? 'Completed' : 'Qualified') : 'Not qualified', 'chipIcon' => $record ? 'circle-check' : 'lock', 'chipOn' => (bool) $record])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['bolt', 'cyan', 'One Stroke Amount', '$'.number_format($record->amount ?? $total, 2), 'Slots 1 to 7'],
            ['cash', 'lime', 'Earned', '$'.number_format($earned, 2), 'of $'.number_format($cap, 2)],
            ['chart-pie', 'blue', "Today's Pool", '$'.number_format($todayPool, 2), $fmtPct($percent).'% of $'.number_format($todayTurnover, 2)],
            ['users', 'cyan', 'Members Sharing', $activeMembers, 'Below '.$fmtPct($capMultiplier).'x'],
        ]])

        @if($record)
            <div class="vx-card">
                <div class="vx-section-head">
                    <span class="vx-section-icon"><i class="ti ti-target"></i></span>
                    <h3 class="vx-section-title">My {{ $fmtPct($capMultiplier) }}x progress</h3>
                </div>
                <div class="d-flex justify-content-between mb-1" style="font-size:.85rem;color:#9bb5d9"><span>${{ number_format($earned, 2) }} earned</span><span>${{ number_format(max(0, $cap - $earned), 2) }} left</span></div>
                <div class="vx-bar vx-bar-gold" style="height:12px"><span style="width: {{ min(100, round($earned / max(1, $cap) * 100, 1)) }}%"></span></div>
                @if($record->status === 'active')
                    <p class="mt-2 mb-0" style="color:#9bb5d9;font-size:.82rem">Your share today so far ≈ <b class="text-white">${{ number_format(min($estimate, max(0, $cap - $earned)), 2) }}</b></p>
                @endif
            </div>
        @else
            <div class="vx-card">
                <div class="vx-section-head">
                    <span class="vx-section-icon"><i class="ti ti-bolt"></i></span>
                    <h3 class="vx-section-title">Slots 1 to 7 in one payment</h3>
                </div>
                <div class="vx-os-slots">
                    @foreach($bundle['slots'] as $s)
                        <div class="vx-os-slot {{ $s <= (int) $progress['current_slot'] ? 'is-on' : '' }}"><span>Slot {{ $s }}</span><b>${{ number_format($slotAmounts[$s] ?? 0, 0) }}</b></div>
                    @endforeach
                </div>
                <div class="vx-os-total">
                    <div>
                        <span style="color:#9bb5d9;font-size:.78rem;font-weight:700;text-transform:uppercase">Total</span>
                        <div class="big">${{ number_format($total, 2) }}</div>
                        @if($walletMode)
                            <small style="color:{{ $short > 0 ? '#FFB547' : '#00D99A' }};font-weight:700">{{ $chainMode ? 'Your wallet' : 'Demo wallet' }}: {{ number_format($mockBalance, 2) }} USDT {{ $short > 0 ? '— need '.number_format($short, 2).' more' : '✓' }}</small>
                        @endif
                    </div>
                    <div class="d-flex flex-wrap gap-2">
                        @if($canBuy)
                            @if($walletMode && $short > 0)
                                <button type="button" class="btn btn-warning fw-bold" data-vx-faucet="{{ min($faucetMax, ceil($short)) }}"><i class="ti ti-droplet"></i> Add {{ number_format(min($faucetMax, ceil($short)), 0) }} {{ $chainMode ? 'Mock' : 'Demo' }} USDT</button>
                            @endif
                            <button type="button" class="btn btn-primary fw-bold" id="vxOneStrokeBtn" data-total="{{ $total }}" @disabled($walletMode && $short > 0)><i class="ti ti-bolt"></i> Activate Slots 1–7</button>
                        @endif
                    </div>
                </div>
                @unless($canBuy)
                    <div class="vx-note mt-3"><i class="ti ti-alert-triangle"></i> You already have Slot {{ $progress['current_slot'] }}. One Stroke is only for members with no slot yet. <a class="vx-link" href="{{ URL::to('/') }}/slots">Activate next slot</a></div>
                @endunless
            </div>
        @endif

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">Daily payouts</h3>
            </div>
            @if($history->isEmpty())
                <div class="vx-empty"><i class="ti ti-calendar"></i>No payout yet</div>
            @else
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead><tr><th>Day</th><th>Turnover</th><th>Pool</th><th>Members</th><th>You got</th><th>Transaction</th></tr></thead>
                        <tbody>
                            @foreach($history as $h)
                                <tr>
                                    <td class="text-white">{{ optional($h->run->period_start)->format('d M Y') }}</td>
                                    <td>${{ number_format($h->run->business ?? 0, 2) }}</td>
                                    <td>${{ number_format($h->run->pool_amount ?? 0, 2) }}</td>
                                    <td>{{ $h->run->eligible_count ?? 0 }}</td>
                                    <td><b class="vx-money">+${{ number_format($h->amount, 2) }}</b></td>
                                    <td>@include('users.veyrix.partials.tx', ['tx' => $h->tx])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="vx-pager">{{ $history->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection

@section('jscontent')
<script>
    window.veyrixIncome = {
        faucetUrl: @json(URL::to('/').'/process-veyrix-mock-usdt-faucet'),
        oneStrokeUrl: @json(URL::to('/').'/process-veyrix-one-stroke'),
        chain: @json($chainMode),
        memberWallet: @json($memberWallet ?? '')
    };
</script>
<script src="{{ URL::to('/') }}/assets/js/users/veyrix-income.0.1.js?v=2"></script>
@endsection
