@extends('users.master')

@php
    $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.');
    $chainMode = $chainMode ?? false;
@endphp

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'arrow-down-circle', 'title' => 'Withdraw', 'sub' => $chainMode ? '' : $fmtPct($feePercent).'% fee on every withdrawal'])

        @if($chainMode)
            <div class="vx-card">
                <div class="vx-done">
                    <span class="vx-done-ic"><i class="ti ti-check"></i></span>
                    <b>No withdrawal needed</b>
                    <p>Every income comes straight to your wallet.</p>
                    <a href="{{ URL::to('/') }}/veyrix-wallet" class="btn btn-primary fw-bold"><i class="ti ti-wallet"></i> View my income</a>
                </div>
            </div>
        @else
            @include('users.veyrix.partials.tiles', ['tiles' => [
                ['wallet', 'cyan', 'Available Balance', '$'.number_format($balance, 2), 'Income wallet'],
                ['arrow-down-circle', 'blue', 'Total Withdrawn', '$'.number_format($totalWithdrawn, 2), 'Fee paid $'.number_format($totalFee, 2)],
                ['coin', 'lime', $demoMode ? 'Demo Wallet' : 'Network', $demoMode ? number_format($mockBalance, 2) : 'BEP20', $demoMode ? 'Mock USDT' : 'USDT'],
            ]])
            <div class="vx-narrow">
                <div class="vx-card">
                    <label for="vxWdAmount" class="vx-label d-block mb-1">Amount (USD) · minimum ${{ number_format($minAmount, 2) }}</label>
                    <div class="d-flex gap-2 mb-3">
                        <input type="number" id="vxWdAmount" class="vx-form-input" min="{{ $minAmount }}" max="{{ $balance }}" step="0.01" placeholder="0.00">
                        <button type="button" class="btn btn-outline-info fw-bold" id="vxWdMax">Max</button>
                    </div>
                    <div class="vx-kv"><span>You withdraw</span><b>$<span data-vx-wd="amount">0.00</span></b></div>
                    <div class="vx-kv"><span>Fee {{ $fmtPct($feePercent) }}%</span><b style="color:#FF8494">−$<span data-vx-wd="fee">0.00</span></b></div>
                    <div class="vx-kv"><span>You receive</span><b style="color:#8fe03a;font-size:1.2rem">$<span data-vx-wd="net">0.00</span></b></div>
                    <button type="button" class="btn btn-primary w-100 fw-bold mt-3" id="vxWdBtn" disabled><i class="ti ti-check"></i> Withdraw</button>
                    @if($balance < $minAmount)
                        <div class="vx-note mt-3"><i class="ti ti-info-circle"></i> Balance is below the ${{ number_format($minAmount, 2) }} minimum.</div>
                    @endif
                </div>
            </div>
        @endif

        @if(! $chainMode || $history->isNotEmpty())
        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">History</h3>
            </div>
            @if($history->isEmpty())
                <div class="vx-empty"><i class="ti ti-receipt"></i>No withdrawal yet</div>
            @else
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead><tr><th>Date</th><th>Status</th><th>Amount</th><th>Fee</th><th>Transaction</th><th>Received</th></tr></thead>
                        <tbody>
                            @foreach($history as $w)
                                <tr>
                                    <td>{{ optional($w->created_at)->format('d M Y, h:i A') }}</td>
                                    <td><span class="vx-badge vx-badge-direct">{{ ucfirst($w->status) }}</span></td>
                                    <td>${{ number_format($w->amount, 2) }}</td>
                                    <td>−${{ number_format($w->fee, 2) }}</td>
                                    <td>{{ $w->payment_mode === 'demo' ? 'Demo' : 'BEP20' }} <span class="vx-dim">{{ substr((string) $w->tx_hash, 0, 10) }}…{{ substr((string) $w->tx_hash, -6) }} → {{ obscureAddress((string) $w->to_wallet) }}</span></td>
                                    <td><b class="vx-money">${{ number_format($w->net_amount, 2) }}</b></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="vx-pager">{{ $history->links() }}</div>
            @endif
        </div>
        @endif

    </div>
</div>
@endsection

@section('jscontent')
@unless($chainMode)
<script>
    window.veyrixIncome = {
        withdrawUrl: @json(URL::to('/').'/process-veyrix-withdraw'),
        feePercent: {{ (float) $feePercent }},
        minAmount: {{ (float) $minAmount }},
        balance: {{ (float) $balance }}
    };
</script>
<script src="{{ URL::to('/') }}/assets/js/users/veyrix-income.0.1.js?v=1"></script>
@endunless
@endsection
