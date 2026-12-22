@extends('users.master')

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'cash', 'title' => $pageTitle ?? 'Slot Income', 'sub' => 'Paid to you after the 5% fee'])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['user-check', 'cyan', 'Direct Income', '$'.number_format($totals['direct'], 2), '40% of directs\' slots'],
            ['sitemap', 'blue', 'Level Income', '$'.number_format($totals['level'], 2), 'Levels 1 to 4'],
            ['receipt', 'red', '5% Fee', '-$'.number_format($totals['fee'], 2), 'To company'],
            ['wallet', 'lime', 'Total Received', '$'.number_format($totals['received'], 2), 'After fee'],
        ]])

        <div class="vx-tabs mb-3">
            @foreach(['' => 'All', 'direct' => 'Direct', 'level' => 'Level', 'rebirth' => 'Rebirth'] as $t => $label)
                <a href="{{ URL::to('/') }}/slot-income{{ $t !== '' ? '?type='.$t : '' }}" class="vx-tab {{ ($type ?? '') === $t ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
        </div>

        @if(in_array($type ?? '', ['', 'level'], true))
            <form method="get" action="{{ URL::to('/') }}/slot-income" class="vx-filter mb-3">
                <input type="hidden" name="type" value="level">
                <select class="form-control" name="level" aria-label="Level" onchange="this.form.submit()">
                    <option value="">All Levels</option>
                    @foreach($levelPercents as $lv => $percent)
                        <option value="{{ $lv }}" @selected($level === (int) $lv)>Level {{ $lv }} ({{ (float) $percent }}%)</option>
                    @endforeach
                </select>
            </form>
        @endif

        <div class="vx-card">
            <div class="vx-section-head">
                <span class="vx-section-icon"><i class="ti ti-history"></i></span>
                <h3 class="vx-section-title">History</h3>
                <span class="vx-count">{{ $rows->total() }}</span>
            </div>

            @if($rows->isEmpty())
                <div class="vx-empty"><i class="ti ti-coin"></i>No income yet</div>
            @else
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead>
                            <tr><th>Date</th><th>Type</th><th>Received</th><th>From</th><th>Slot</th><th>Amount</th><th>5% Fee</th><th>Transaction</th></tr>
                        </thead>
                        <tbody>
                            @foreach($rows as $row)
                                @php
                                    $log = $row->ewalletLog;
                                    $fee = $log ? (float) $log->admin_charge : 0.0;
                                    $net = $log ? (float) $log->amount : (float) $row->amount;
                                    $isRebirth = ! in_array($row->commission_type, ['direct', 'level'], true);
                                @endphp
                                <tr>
                                    <td>{{ optional($row->created_at)->format('d M Y, h:i A') }}</td>
                                    <td>
                                        @if($row->commission_type === 'direct')
                                            <span class="vx-badge vx-badge-direct">Direct</span>
                                        @elseif($row->commission_type === 'level')
                                            <span class="vx-badge vx-badge-level">Level {{ $row->level }}</span>
                                        @else
                                            <span class="vx-badge vx-badge-rebirth">Rebirth L{{ $row->level }}</span>
                                        @endif
                                    </td>
                                    @if($isRebirth)
                                        <td><b class="vx-money is-gold">${{ number_format($row->amount, 2) }}</b> <span class="vx-dim">saved for rebirth</span></td>
                                    @else
                                        <td><b class="vx-money">+${{ number_format($net, 2) }}</b></td>
                                    @endif
                                    <td>{{ $row->fromUser ? ($row->fromUser->system_id ? 'ID '.$row->fromUser->system_id : obscureAddress(explode('-', (string) $row->fromUser->username)[0])) : '—' }}</td>
                                    <td>Slot {{ $row->slot_number }} <span class="vx-dim">· {{ rtrim(rtrim(number_format($row->percent, 3), '0'), '.') }}%</span></td>
                                    <td>${{ number_format($row->amount, 2) }}</td>
                                    <td>{{ $isRebirth ? '—' : '-$'.number_format($fee, 2) }}</td>
                                    <td>@include('users.veyrix.partials.tx', ['tx' => $row->tx])</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
                <div class="vx-pager">{{ $rows->links() }}</div>
            @endif
        </div>

    </div>
</div>
@endsection
