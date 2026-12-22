@extends('users.master')

@php $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.'); @endphp

@section('extra')
@include('users.veyrix.partials.styles')
<style>
    .vx-stage-grid { display: grid; grid-template-columns: repeat(4, minmax(0, 1fr)); gap: .8rem; }
    @media (max-width: 991.98px) { .vx-stage-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); } }
    .vx-stage { padding: 1rem; border-radius: 16px; border: 1px solid rgba(130, 152, 181, .3); background: rgba(8, 21, 47, .6); display: flex; flex-direction: column; gap: .45rem; }
    .vx-stage.is-on { border-color: rgba(0, 217, 154, .55); background: linear-gradient(150deg, rgba(0, 217, 154, .12), rgba(6, 23, 71, .9)); }
    .vx-stage-no { color: #9bdfff; font-size: .75rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; }
    .vx-stage-need { color: #fff; font-size: 1.5rem; font-weight: 800; }
    .vx-stage-top { display: flex; align-items: center; justify-content: space-between; gap: 6px; }
    .vx-stage .vx-kv { padding: .3rem 0; font-size: .8rem; }
    .vx-stage small { color: #9bb5d9; font-size: .76rem; }
</style>
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'crown', 'title' => 'Weekly Salary', 'sub' => $fmtPct($percent).'% of weekly business per stage, for '.$maxWeeks.' weeks',
            'chip' => $stage > 0 ? 'Stage '.$stage : 'No stage yet', 'chipIcon' => 'crown', 'chipOn' => $stage > 0])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['users', 'cyan', 'My Directs', $directs, 'With an active slot'],
            ['chart-pie', 'blue', 'Pool per Stage', '$'.number_format($week->salary_pool, 2), 'This week so far'],
            ['chart-bar', 'lime', 'Weekly Business', '$'.number_format($week->business, 2), $week->start->format('d M').' – '.$week->end->format('d M')],
            ['cash', 'cyan', 'Total Salary', '$'.number_format($total, 2), 'Received'],
        ]])

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-stairs-up"></i></span>
                <h3 class="vx-section-title">Stages</h3>
            </div>
            <div class="vx-stage-grid">
                @foreach($stages as $s)
                    <div class="vx-stage {{ $s->reached ? 'is-on' : '' }}">
                        <div class="vx-stage-top">
                            <span class="vx-stage-no">Stage {{ $s->stage }}</span>
                            <span class="vx-badge {{ $s->reached ? 'vx-badge-direct' : 'vx-badge-company' }}">{{ $s->reached ? ($s->weeks_left > 0 ? 'Earning' : 'Done') : ($s->need - $directs).' more' }}</span>
                        </div>
                        <span class="vx-stage-need">{{ $s->need }} <small>directs</small></span>
                        <div class="vx-bar"><span style="width: {{ min(100, round($directs / max(1, $s->need) * 100)) }}%"></span></div>
                        <div class="vx-kv"><span>Weeks paid</span><b>{{ $s->weeks_paid }} / {{ $maxWeeks }}</b></div>
                        <div class="vx-kv"><span>Members</span><b>{{ $s->eligible_now }}</b></div>
                        <div class="vx-kv"><span>My share</span><b>{{ $s->reached && $s->weeks_left > 0 ? '≈ $'.number_format($s->estimate, 2) : '—' }}</b></div>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">Salary history</h3>
            </div>
            @if($history->isEmpty())
                <div class="vx-empty"><i class="ti ti-calendar"></i>No salary yet</div>
            @else
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead><tr><th>Week</th><th>Stage</th><th>Business</th><th>Pool</th><th>Members</th><th>You got</th><th>Transaction</th></tr></thead>
                        <tbody>
                            @foreach($history as $h)
                                <tr>
                                    <td>{{ optional($h->run->period_start)->format('d M') }} – {{ optional($h->run->period_end)->format('d M Y') }}</td>
                                    <td><span class="vx-badge vx-badge-level">Stage {{ $h->stage }}</span></td>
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
