@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'lock', 'title' => 'Change Password', 'sub' => ''])

        <div class="vx-narrow">
            <div class="vx-card vx-form">
                <form enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-12"><x-input type="password" name="old_password" id="old_password" placeholder="Old Password" value="" /></div>
                        <div class="col-12"><x-input type="password" name="new_password" id="new_password" placeholder="New Password" value="" /></div>
                        <div class="col-12"><x-input type="password" name="con_password" id="con_password" placeholder="Confirm Password" value="" /></div>
                    </div>
                </form>
                <button type="submit" class="btn btn-primary btn-submit w-100 fw-bold mt-3">Change Password</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/reset-password.js"></script>
@endsection
