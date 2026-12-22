@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'users', 'title' => 'Direct Referrals', 'sub' => 'Members you sponsored'])

        <div class="vx-tabs mb-3">
            @foreach(['alluser' => ['', 'All'], 'paiduser' => ['1', 'Active'], 'unpaiduser' => ['0', 'Inactive']] as $fid => $f)
                <label class="vx-tab"><input type="radio" name="paid_search" id="{{ $fid }}" value="{{ $f[0] }}" @checked($f[0] === '') onclick="oTable.draw();">{{ $f[1] }}</label>
            @endforeach
        </div>

        <div class="vx-card">
            <table class="vx-table" id="tableList" style="width:100%">
                <thead><tr><th>#</th><th>System ID</th><th>Member</th><th>Activated</th><th>Topup</th><th>Status</th><th>Joined</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/my-referral.0.4.js?v=7"></script>
@endsection
