@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'hierarchy', 'title' => 'Team Level', 'sub' => 'Everyone in your team, by level'])

        <div class="vx-filter mb-3">
            <select class="form-control" name="level" id="level" aria-label="Level" onchange="oTable.draw()">
                <option value="0">All Levels</option>
                @for($i = 1; $i <= 25; $i++)
                    <option value="{{ $i }}">Level {{ $i }}</option>
                @endfor
            </select>
            <select class="form-control" name="paidsearch" id="paidsearch" aria-label="Status" onchange="oTable.draw()">
                <option value="">All Members</option>
                <option value="1">Active</option>
                <option value="0">Inactive</option>
            </select>
        </div>

        <div class="vx-card">
            <table class="vx-table" id="tableList" style="width:100%">
                <thead><tr><th>#</th><th>Member</th><th>Sponsor</th><th>Activated</th><th>Topup</th><th>Status</th><th>Joined</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/downline-report.1.1.js?v=7"></script>
@endsection
