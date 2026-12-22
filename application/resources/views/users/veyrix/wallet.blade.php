@extends('users.master')

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'wallet', 'title' => 'Wallet & Transactions', 'sub' => ($chainMode ?? false) ? 'Income goes straight to your wallet' : 'All your income and withdrawals'])

        @include('users.veyrix.partials.tiles', ['tiles' => ($chainMode ?? false) ? [
            ['cash', 'lime', 'Total Received', '$'.number_format($totalIncome, 2), 'After fee'],
            ['chart-bar', 'blue', 'Before Fee', '$'.number_format($totalIncome + $totalFee, 2), 'All income'],
            ['receipt', 'red', '5% Fee', '-$'.number_format($totalFee, 2), 'To company'],
            ['wallet', 'cyan', 'My Wallet', number_format($chainBalance, 2), 'Mock USDT'],
        ] : [
            ['wallet', 'cyan', 'Available Balance', '$'.number_format($balance, 2), 'Income wallet'],
            ['cash', 'lime', 'Total Income', '$'.number_format($totalIncome, 2), 'All income types'],
            ['arrow-down-circle', 'blue', 'Total Withdrawn', '$'.number_format($totalWithdrawn, 2), 'Before 5% fee'],
            ['coin', 'blue', $demoMode ? 'Demo Wallet' : 'Network', $demoMode ? number_format($mockBalance, 2) : 'BEP20', $demoMode ? 'Mock USDT' : 'USDT'],
        ]])

        @unless($chainMode ?? false)
            <a href="{{ URL::to('/') }}/veyrix-withdraw" class="btn btn-primary fw-bold mb-3"><i class="ti ti-arrow-down-circle"></i> Withdraw</a>
        @endunless

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-chart-pie"></i></span>
                <h3 class="vx-section-title">Income by type</h3>
            </div>
            <div class="vx-rules">
                @foreach($breakdown as $b)
                    <div class="vx-rule"><b>${{ number_format($b->amount, 2) }}</b><span>{{ $b->label }}</span></div>
                @endforeach
            </div>
        </div>

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">Transactions</h3>
                <span class="vx-count">{{ $logs->total() }}</span>
            </div>
            @if($logs->isEmpty())
                <div class="vx-empty"><i class="ti ti-wallet"></i>No transaction yet</div>
            @else
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead><tr><th>Date</th><th>Amount</th><th>Type</th><th>Details</th><th>Transaction</th></tr></thead>
                        <tbody>
                            @foreach($logs as $l)
                                @php
                                    $credit = (int) $l->txn_type === 1;
                                    $key = $typeNames[(int) $l->earning_type] ?? null;
                                    $label = $credit ? ($labels[$key] ?? 'Income') : 'Withdrawal';
                                @endphp
                                <tr>
                                    <td class="vx-dim">{{ \Carbon\Carbon::parse($l->created_at)->format('d M Y, h:i A') }}</td>
                                    <td><b class="vx-money {{ $credit ? '' : 'is-red' }}">{{ $credit ? '+' : '−' }}${{ number_format($l->amount, 2) }}</b></td>
                                    <td><span class="vx-badge {{ $credit ? 'vx-badge-direct' : 'vx-badge-off' }}">{{ $label }}</span></td>
                                    <td class="vx-wrap">{{ preg_replace(['/^Veyrix .*?Commission.*? — /u', '/ · 5% fee .*$/u'], '', (string) $l->description) }}</td>
                                    <td>@include('users.veyrix.partials.tx', ['tx' => $l->tx])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="vx-pager">{{ $logs->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
