@extends('users.master')

@section('extra')
@include('users.veyrix.partials.styles')
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'refresh', 'title' => 'Rebirth', 'sub' => 'A full tree buys you a new ID of the same slot'])

        @include('users.veyrix.partials.tiles', ['tiles' => [
            ['id', 'cyan', 'My IDs', $nodes->count(), 'All slots'],
            ['refresh', 'lime', 'Rebirth IDs', $rebirthIds, 'Made automatically'],
            ['sitemap', 'blue', 'Full Trees', $completed, $capacity.' places each'],
            ['coin', 'cyan', 'Rebirth Fund Used', '$'.number_format($fundTotal, 2), 'From Level 4'],
        ]])

        @forelse($bySlot as $slot => $list)
            <div class="vx-card">
                <div class="vx-section-head">
                    <span class="vx-section-icon"><i class="ti ti-sitemap"></i></span>
                    <h3 class="vx-section-title">Slot {{ $slot }} <span class="vx-dim">· ${{ number_format($list->first()->amount, 0) }}</span></h3>
                    <span class="vx-count">{{ $list->count() }} {{ $list->count() === 1 ? 'ID' : 'IDs' }}</span>
                </div>
                <div class="vx-table-wrap">
                    <table class="vx-table">
                        <thead><tr><th>ID</th><th>Status</th><th>Tree</th><th>Next rebirth</th><th>Fund</th><th>Created</th><th></th></tr></thead>
                        <tbody>
                            @foreach($list as $n)
                                <tr>
                                    <td><b class="text-white">#{{ $n->cycle }}</b>
                                        <span class="vx-badge {{ $n->source === 'rebirth' ? 'vx-badge-rebirth' : 'vx-badge-level' }}">{{ $n->source === 'rebirth' ? 'Rebirth' : 'Purchase' }}</span></td>
                                    <td>
                                        @if($n->status === 'completed')
                                            <span class="vx-badge vx-badge-company">Completed</span>
                                        @else
                                            <span class="vx-badge vx-badge-direct">Active</span>
                                        @endif
                                    </td>
                                    <td>
                                        {{ $n->filled_count }} / {{ $capacity }}
                                        <div class="vx-bar mt-1"><span style="width: {{ min(100, round($n->filled_count / max(1, $capacity) * 100)) }}%"></span></div>
                                    </td>
                                    <td>
                                        {{ $n->rebirth_progress }} / {{ $needed }}
                                        <div class="vx-bar vx-bar-gold mt-1"><span style="width: {{ round($n->rebirth_progress / max(1, $needed) * 100) }}%"></span></div>
                                    </td>
                                    <td>${{ number_format($n->rebirth_fund, 2) }}</td>
                                    <td>{{ optional($n->created_at)->format('d M Y, h:i A') }}</td>
                                    <td><a class="vx-link" href="{{ URL::to('/') }}/slot-tree?slot={{ $n->slot_number }}&id={{ $n->id }}">View tree <i class="ti ti-arrow-right"></i></a></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>
        @empty
            <div class="vx-card"><div class="vx-empty"><i class="ti ti-refresh"></i>No slot yet<br><a class="btn btn-primary fw-bold mt-3" href="{{ URL::to('/') }}/slots">Activate Slot 1</a></div></div>
        @endforelse

    </div>
</div>
@endsection
