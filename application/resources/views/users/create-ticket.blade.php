@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'lifebuoy', 'title' => 'Create Ticket', 'sub' => 'We reply inside the ticket'])

        <div class="vx-narrow">
            <div class="vx-card vx-form">
                <form enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-12"><x-select name="type" id="type" label="Ticket Type" :options="['' => 'Select Ticket Type', 'GENERAL' => 'GENERAL', 'SLOT RELATED' => 'SLOT RELATED', 'DEPOSIT' => 'DEPOSIT', 'WITHDRAWL' => 'WITHDRAWL', 'RE-TOP UP' => 'RE-TOP UP', 'AUTO UPGRADE' => 'AUTO UPGRADE', 'PAYMENT FAILED' => 'PAYMENT FAILED', 'OTHERS' => 'OTHERS']"/></div>
                        <div class="col-12"><x-input type="text" name="title" id="title" placeholder="Title" value="" /></div>
                        <div class="col-12"><x-input type="text" name="desc" id="desc" placeholder="Message" value="" /></div>
                        <div class="col-12">
                            <label for="photo" class="vx-label d-block mb-1">Picture (optional)</label>
                            <input type="file" class="form-control" name="photo" id="photo" accept="image/*">
                        </div>
                    </div>
                </form>
                <button type="submit" class="btn btn-primary btn-submit w-100 fw-bold mt-3">Submit Ticket</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/create-ticket.js?v=2"></script>
@endsection
