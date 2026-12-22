@extends('users.master')
@section('extra')
@include('users.veyrix.partials.styles')
@endsection
@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        @include('users.veyrix.partials.head', ['icon' => 'shield-lock', 'title' => 'Google 2FA', 'sub' => 'Extra lock for your account'])

        <div class="vx-narrow">
            <div class="vx-card vx-form">
                @if($is_setup != 0)
                    <div class="vx-done">
                        <span class="vx-done-ic"><i class="ti ti-shield-check"></i></span>
                        <b>2FA is on</b>
                        <p>A code is asked when you update your profile.</p>
                    </div>
                @elseif($secret === '' || $qrcode === '#')
                    <div class="vx-empty"><i class="ti ti-qrcode"></i>2FA is not available right now</div>
                @else
                    <div class="vx-qr">
                        <img src="{{ $qrcode }}" alt="QR code for Google Authenticator">
                        <p>Scan with Google Authenticator, or enter this key:</p>
                        <code>{{ $secret }}</code>
                    </div>
                    <input type="hidden" id="secret" value="{{ $secret }}">
                    <x-input type="text" name="code" id="code" placeholder="6-digit code" value="" />
                    <button type="submit" class="btn btn-primary btn-submit w-100 fw-bold">Enable 2FA</button>
                    <p class="vx-sub mt-2 mb-0 text-center">Get the app: <a class="vx-link" href="https://play.google.com/store/apps/details?id=com.google.android.apps.authenticator2" target="_blank" rel="noopener">Android</a> · <a class="vx-link" href="https://apps.apple.com/app/google-authenticator/id388497605" target="_blank" rel="noopener">iPhone</a></p>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
@section('jscontent')
<script src="{{ URL::to('/') }}/assets/js/users/secure-account.js"></script>
@endsection
