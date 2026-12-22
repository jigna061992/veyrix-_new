@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'ticket', 'title' => str_replace('-', ' ', $page_titel), 'sub' => ''])

        <div class="vx-tabs mb-3">
            @foreach(['I/Open-Ticket' => 'Open', 'II/On-Hold-Ticket' => 'On Hold', 'III/Close-Ticket' => 'Closed'] as $path => $label)
                <a href="{{ URL::to('/') }}/ticket/{{ $path }}" class="vx-tab {{ request()->is('ticket/'.$path) ? 'active' : '' }}">{{ $label }}</a>
            @endforeach
            <a href="{{ URL::to('/') }}/create-ticket" class="vx-tab ms-auto"><i class="ti ti-plus"></i> New</a>
        </div>

        <div class="vx-card">
            <table class="vx-table" id="tblTicketHistory" style="width:100%">
                <thead><tr><th>#</th><th>Ticket No</th><th>Type</th><th>Title</th><th>Status</th><th>Created</th><th>Action</th></tr></thead>
                <tbody></tbody>
            </table>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<input type="hidden" id="memberid" value="{{ $member_id }}">
<input type="hidden" id="status" value="{{ $status }}">

<div class="modal fade vx-chat" id="message-chat" tabindex="-1" role="dialog" aria-labelledby="ModalLabel" aria-hidden="true" data-bs-backdrop="static" data-bs-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="ModalLabel">Ticket : </h5>
                <button type="button" class="btn-close btn-close-white" aria-label="Close" onclick="closeopenmegbox();"></button>
            </div>
            <div class="modal-body">
                <input type="hidden" id="ticket_id" value="0">
                <input type="hidden" id="lastmsgid" value="0">
                <div id="chatmsg"></div>
            </div>
            <div class="modal-footer">
                <input type="text" class="form-control" id="txt_message" placeholder="Type message...">
                <button type="button" class="btn btn-primary btn-send-msg" aria-label="Send"><i class="ti ti-send"></i></button>
            </div>
        </div>
    </div>
</div>

<script src="{{ URL::to('/') }}/assets/js/users/ticket-history.js?v=5"></script>
@endsection
