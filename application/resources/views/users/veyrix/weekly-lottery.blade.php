@extends('users.master')

@php $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.'); @endphp

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'ticket', 'title' => 'Weekly Lottery', 'sub' => 'One random winner takes the whole pool',
            'chip' => $summary->lottery_eligible ? 'Entered' : 'Not entered', 'chipIcon' => $summary->lottery_eligible ? 'circle-check' : 'lock', 'chipOn' => (bool) $summary->lottery_eligible])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['gift', 'lime', 'Lottery Pool', '$'.number_format($summary->lottery_pool, 2), $fmtPct($percent).'% of $'.number_format($week->business, 2)],
            ['ticket', 'cyan', 'Entries', $entries, $summary->lottery_eligible && $entries > 0 ? 'Your chance 1 in '.$entries : 'This week'],
            ['clock', 'blue', 'Draw', $week->end->format('d M'), $week->end->format('l, h:i A')],
            ['trophy', 'cyan', 'Total Won', '$'.number_format($summary->lottery_won, 2), $myWins->count().' '.($myWins->count() === 1 ? 'win' : 'wins')],
        ]])

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-ticket"></i></span>
                <h3 class="vx-section-title">Slots needed to enter</h3>
            </div>
            <div class="vx-rules vx-rules-2">
                @foreach($requiredSlots as $rs)
                    <div class="vx-rule"><b>${{ number_format($slotAmounts[$rs] ?? 0, 0) }}</b><span>Slot {{ $rs }}</span></div>
                @endforeach
            </div>
            @unless($summary->lottery_eligible)
                <a class="btn btn-primary fw-bold w-100 mt-3" href="{{ URL::to('/') }}/slots">Activate slots to enter</a>
            @endunless
        </div>

        @if($results->isNotEmpty())
        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">Past draws</h3>
            </div>
            <div class="vx-table-wrap">
                <table class="vx-table">
                    <thead><tr><th>Week</th><th>Business</th><th>Entries</th><th>Winner</th><th>Pool</th><th>Transaction</th></tr></thead>
                    <tbody>
                        @foreach($results as $r)
                            @php $p = $r->payouts->first(); @endphp
                            <tr>
                                <td class="text-white">{{ $r->period_start->format('d M') }} – {{ $r->period_end->format('d M Y') }}</td>
                                <td>${{ number_format($r->business, 2) }}</td>
                                <td>{{ $r->eligible_count }}</td>
                                <td>
                                    @if($p)
                                        <span class="vx-badge {{ (int) $p->user_id === (int) auth()->id() ? 'vx-badge-win' : 'vx-badge-level' }}">ID {{ $p->user->system_id ?? '—' }}{{ (int) $p->user_id === (int) auth()->id() ? ' (You)' : '' }}</span>
                                    @else
                                        <span class="vx-dim">No entries</span>
                                    @endif
                                </td>
                                <td><b class="vx-money is-gold">${{ number_format($r->pool_amount, 2) }}</b></td>
                                <td>@include('users.veyrix.partials.tx', ['tx' => $p->tx ?? null])</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif

    </div>
</div>
@endsection
