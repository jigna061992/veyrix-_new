@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'user', 'title' => 'My Profile', 'sub' => ''])

        <div class="vx-narrow">
            <div class="vx-card vx-form">
                <form enctype="multipart/form-data">
                    <div class="row g-3">
                        <div class="col-md-6"><x-input type="text" name="system_id" id="system_id" placeholder="System ID" value="" /></div>
                        <div class="col-md-6"><x-input type="text" name="username" id="username" placeholder="Username" value="" /></div>
                        <div class="col-md-6"><x-input type="text" name="firstname" id="firstname" placeholder="First Name" value="" /></div>
                        <div class="col-md-6"><x-input type="text" name="lastname" id="lastname" placeholder="Last Name" value="" /></div>
                        <div class="col-md-6"><x-input type="email" name="email" id="email" placeholder="Email" value="" /></div>
                        <div class="col-md-6"><x-input type="text" name="mobile" id="mobile" placeholder="Mobile Number" value="" /></div>
                        <div class="col-6"><x-input type="text" name="country_code" id="country_code" placeholder="Country Code" value="" /></div>
                        <div class="col-6"><x-input type="text" name="city" id="city" placeholder="City" value="" /></div>
                        @if($user->kit_id > 0 && $user->is_authenticator == 1)
                            <div class="col-12"><x-input type="text" name="otp" id="otp" placeholder="Google 2FA Code" value=""/></div>
                        @endif
                    </div>
                </form>
                <button type="submit" class="btn btn-primary btn-submit w-100 fw-bold mt-3">Save Profile</button>
            </div>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/my-profile.1.3.js?v=3"></script>
@endsection
