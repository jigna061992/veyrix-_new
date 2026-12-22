@extends('users.master')

@php
    $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.');
    $ord = fn ($n) => $n.([1 => 'st', 2 => 'nd', 3 => 'rd'][$n] ?? 'th');
@endphp

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'trophy', 'title' => 'Weekly Reward', 'sub' => 'Most new directs this week wins',
            'chip' => $entered ? 'Entered' : 'Not entered', 'chipIcon' => $entered ? 'circle-check' : 'lock', 'chipOn' => $entered])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['user-check', 'cyan', 'New Directs', $summary->week_directs.' / '.$summary->reward_required, 'This week'],
            ['gift', 'lime', 'Prize Pool', '$'.number_format($summary->reward_pool, 2), $fmtPct(array_sum($ranks)).'% of $'.number_format($week->business, 2)],
            ['clock', 'blue', 'Week Closes', $week->end->format('d M'), $week->end->format('l, h:i A')],
            ['trophy', 'cyan', 'Total Won', '$'.number_format($summary->reward_won, 2), $myWins->count().' '.($myWins->count() === 1 ? 'win' : 'wins')],
        ]])

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-medal"></i></span>
                <h3 class="vx-section-title">Prizes this week</h3>
            </div>
            <div class="vx-podium">
                @foreach($ranks as $rank => $pct)
                    <div class="vx-place is-{{ $rank }}">
                        <i class="ti ti-medal"></i>
                        <span>{{ $ord($rank) }}</span>
                        <b>${{ number_format($week->business * $pct / 100, 2) }}</b>
                        <small>{{ $fmtPct($pct) }}%</small>
                    </div>
                @endforeach
            </div>
            @unless($summary->reward_eligible)
                <div class="vx-note mt-3"><i class="ti ti-info-circle"></i> Bring {{ max(1, $summary->reward_required - $summary->week_directs) }} more new direct{{ $summary->reward_required - $summary->week_directs > 1 ? 's' : '' }} this week to enter.</div>
            @endunless
            <div class="vx-note mt-3"><i class="ti ti-lock"></i> Ranks stay hidden during the week. Winners are shown here after the week closes.</div>
        </div>

        @if($results->isNotEmpty())
        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">Past winners</h3>
            </div>
            <div class="vx-table-wrap">
                <table class="vx-table">
                    <thead><tr><th>Week</th><th>Business</th><th>Winners</th><th>Transaction</th></tr></thead>
                    <tbody>
                        @foreach($results as $r)
                            <tr>
                                <td class="text-white">{{ $r->period_start->format('d M') }} – {{ $r->period_end->format('d M Y') }}</td>
                                <td>${{ number_format($r->business, 2) }}</td>
                                <td class="vx-wrap">
                                    @forelse($r->payouts as $p)
                                        <span class="vx-badge {{ (int) $p->user_id === (int) auth()->id() ? 'vx-badge-win' : 'vx-badge-level' }} me-1 mb-1">{{ $ord((int) $p->rank) }}: ID {{ $p->user->system_id ?? '—' }} · ${{ number_format($p->amount, 2) }}{{ (int) $p->user_id === (int) auth()->id() ? ' (You)' : '' }}</span>
                                    @empty
                                        <span class="vx-dim">No winner</span>
                                    @endforelse
                                </td>
                                <td>@include('users.veyrix.partials.tx', ['tx' => optional($r->payouts->first())->tx])</td>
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
