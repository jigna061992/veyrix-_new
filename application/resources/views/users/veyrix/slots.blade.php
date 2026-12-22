@extends('users.master')

@php
    $fmtPct = fn ($p) => rtrim(rtrim(number_format($p, 2), '0'), '.');
    $chainMode = $chainMode ?? false; // VeyrixCore contract + Mock USDT in the member's own wallet
    $walletMode = $demoMode || $chainMode; // a Mock USDT balance to check before paying
    $bySlot = $purchases->keyBy('slot_number'); // transaction link on the active cards
@endphp

@section('extra')
@include('users.veyrix.partials.styles')
<style>
    /* ---- Mock USDT bar ---- */
    .vx-fbar { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 12px 18px; margin: 0 0 18px; padding: 12px 14px; border-radius: 16px; border: 1px solid rgba(0, 210, 255, .28); background: linear-gradient(120deg, rgba(45, 115, 255, .18), rgba(8, 15, 30, .9) 60%); }
    .vx-fbar-bal { display: flex; align-items: center; gap: 12px; min-width: 0; }
    .vx-fbar-bal .vx-ic { flex: 0 0 40px; width: 40px; height: 40px; font-size: 20px; }
    .vx-fbar-bal small { display: block; color: #9fb2cc; font-size: 12px; line-height: 1.3; }
    .vx-fbar-bal b { display: block; color: #fff; font-size: 20px; font-weight: 800; line-height: 1.2; }
    .vx-fbar-get { display: flex; align-items: center; gap: 8px; }
    .vx-fbar-get input { width: 104px; height: 42px; padding: 0 12px; border-radius: 11px; font-size: 15px; font-weight: 700; background: rgba(2, 6, 20, .8) !important; color: #fff !important; border: 1px solid rgba(120, 170, 230, .35) !important; }
    .vx-fbar-get .btn { height: 42px; padding: 0 18px; border-radius: 11px; font-weight: 800; white-space: nowrap; display: inline-flex; align-items: center; justify-content: center; gap: 6px; }

    /* ---- slot cards ---- */
    .vx-slot-grid { display: grid; grid-template-columns: repeat(5, minmax(0, 1fr)); gap: 14px; }
    .vx-slot { --c: 45, 115, 255; position: relative; overflow: hidden; display: flex; flex-direction: column; min-width: 0; min-height: 148px; padding: 16px; border-radius: 20px; border: 1.5px solid transparent;
        /* light runs round every card; brighter and faster on the one that can be bought */
        background: radial-gradient(circle at 100% 0, rgba(var(--c), .3), transparent 55%) padding-box, linear-gradient(160deg, #0a1a3c, #060d20 75%) padding-box,
            conic-gradient(from var(--vx-ang), rgba(var(--c), .22) 0 55%, rgba(var(--c), .9) 80%, #fff 97%, rgba(var(--c), .22) 100%) border-box;
        animation: vx-run 6s linear infinite; box-shadow: 0 10px 26px rgba(3, 6, 15, .55); transition: transform .2s ease, box-shadow .2s ease; }
    .vx-slot:hover { transform: translateY(-3px); box-shadow: 0 14px 30px rgba(3, 6, 15, .6), 0 0 22px rgba(var(--c), .25); }
    .vx-slot.tier-2 { --c: 0, 200, 240; }
    .vx-slot.tier-3 { --c: 240, 190, 70; }
    .vx-slot-top { display: flex; align-items: center; justify-content: space-between; gap: 8px; }
    .vx-slot-no { color: rgb(var(--c)); filter: brightness(1.35); font-size: 13px; font-weight: 800; letter-spacing: .06em; }
    .vx-slot-badge { width: 28px; height: 28px; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-size: 15px; color: #8ea1bd; background: rgba(255, 255, 255, .06); border: 1px solid rgba(255, 255, 255, .14); }
    .vx-slot-badge i { line-height: 1; }
    .vx-slot-amount { margin: auto 0; padding: 12px 0; text-align: center; color: #fff; font-size: 30px; font-weight: 800; line-height: 1.1; letter-spacing: -.01em; text-shadow: 0 0 22px rgba(var(--c), .7); }
    .vx-slot-amount sup { top: -.55em; margin-right: 2px; font-size: .55em; font-weight: 700; color: rgb(var(--c)); filter: brightness(1.35); }
    .vx-slot .btn { width: 100%; height: 40px; padding: 0 8px; border-radius: 12px; font-size: 14px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 6px; }

    .vx-slot.is-purchased .vx-slot-badge { color: #06210a; background: #8fe03a; border-color: #8fe03a; box-shadow: 0 0 12px rgba(143, 224, 58, .5); }
    .vx-slot-stat { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 6px; color: #b9c9df; font-size: 12px; font-weight: 600; line-height: 1.3; }
    .vx-slot-stat i { color: rgb(var(--c)); filter: brightness(1.35); }
    .vx-progress { height: 5px; margin-bottom: 12px; border-radius: 99px; background: rgba(255, 255, 255, .1); overflow: hidden; }
    .vx-progress > span { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #8fe03a, #00d2ff); }
    .vx-slot-acts { display: flex; gap: 8px; }
    .vx-slot-acts .btn { flex: 1 1 auto; min-width: 0; color: #dcecff !important; background: rgba(var(--c), .2) !important; border: 1px solid rgba(var(--c), .5) !important; }
    .vx-slot-acts .btn.is-tx { flex: 0 0 40px; width: 40px; padding: 0; }

    /* the one slot that can be bought now: light runs round its border */
    .vx-slot:nth-child(3n+2) { animation-delay: -2s; }
    .vx-slot:nth-child(3n) { animation-delay: -4s; }
    .vx-slot.is-ready { box-shadow: 0 0 30px rgba(0, 190, 255, .35);
        background: radial-gradient(circle at 50% 35%, rgba(0, 190, 255, .28), transparent 62%) padding-box, linear-gradient(160deg, #0b2452, #07122c) padding-box,
            conic-gradient(from var(--vx-ang), rgba(45, 115, 255, .35) 0 45%, #2d73ff 62%, #00d2ff 80%, #b6ff5c 93%, #fff 97%, rgba(45, 115, 255, .35) 100%) border-box; animation-duration: 3.5s; }
    .vx-slot.is-ready .vx-slot-badge { color: #fff; background: linear-gradient(145deg, #2d73ff, #00c8ff); border-color: transparent; }
    .vx-slot .vx-activate-btn { color: #fff !important; border: 0 !important; background: linear-gradient(100deg, #2d73ff, #00c0f5) !important; box-shadow: 0 6px 18px rgba(0, 150, 255, .45); }
    .vx-slot .vx-activate-btn:hover { filter: brightness(1.12); }
    .vx-slot.is-locked .vx-slot-amount { color: #a9b8ce; text-shadow: none; }
    .vx-slot.is-locked .vx-slot-no, .vx-slot.is-locked .vx-slot-amount sup { opacity: .75; }

    @media (max-width: 1399.98px) { .vx-slot-grid { grid-template-columns: repeat(4, minmax(0, 1fr)); } }
    @media (max-width: 1199.98px) { .vx-slot-grid { grid-template-columns: repeat(3, minmax(0, 1fr)); } }
    @media (max-width: 767.98px) {
        .vx-slot-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .vx-slot { min-height: 122px; padding: 13px; border-radius: 17px; }
        .vx-slot-amount { font-size: 25px; }
        .vx-slot:last-child:nth-child(odd) { grid-column: 1 / -1; }
        .vx-fbar-get { flex: 1 1 100%; }
        .vx-fbar-get input { flex: 0 1 92px; min-width: 0; }
        .vx-fbar-get .btn { flex: 1 1 auto; padding: 0 10px; }
    }
    @media (prefers-reduced-motion: reduce) { .vx-slot { animation: none; } }

    /* ---- modals ---- */
    .vx-buy .modal-dialog { max-width: 390px; margin-left: auto; margin-right: auto; padding: 0 12px; }
    .vx-buy .modal-content { position: relative; padding: 24px 20px 20px; text-align: center; border: 1.5px solid transparent; border-radius: 22px;
        background: radial-gradient(circle at 50% 0, rgba(0, 190, 255, .25), transparent 55%) padding-box, linear-gradient(165deg, #0b1f47, #070d1f 75%) padding-box,
            conic-gradient(from var(--vx-ang), rgba(45, 115, 255, .3) 0 50%, #2d73ff 66%, #00d2ff 82%, #b6ff5c 94%, #fff 97%, rgba(45, 115, 255, .3) 100%) border-box; animation: vx-run 5s linear infinite; }
    .vx-buy .btn-close { position: absolute; right: 16px; top: 16px; margin: 0; padding: 6px; z-index: 1; }
    .vx-buy-ic { width: 54px; height: 54px; margin: 0 auto 10px; border-radius: 17px; display: flex; align-items: center; justify-content: center; color: #fff; font-size: 27px; background: linear-gradient(145deg, #2d73ff, #00c8ff); box-shadow: 0 8px 24px rgba(0, 150, 255, .5); }
    .vx-buy-ic i, .vx-buy .btn i { line-height: 1; }
    .vx-buy-title { margin: 0; color: #b4c8e4; font-size: 15px; font-weight: 700; }
    .vx-buy-amt { margin: 2px 0 16px; color: #fff; font-size: 38px; font-weight: 800; line-height: 1.15; }
    .vx-buy-rows { border-radius: 16px; overflow: hidden; background: rgba(2, 6, 20, .5); border: 1px solid rgba(120, 170, 230, .2); }
    .vx-buy-row { display: flex; align-items: center; gap: 11px; padding: 10px 13px; border-bottom: 1px solid rgba(120, 170, 230, .13); color: #a9bdd8; font-size: 13.5px; text-align: left; }
    .vx-buy-row:last-child { border-bottom: 0; }
    .vx-buy-row .vx-ic { flex: 0 0 34px; width: 34px; height: 34px; border-radius: 11px; font-size: 18px; }
    .vx-buy-row b { margin-left: auto; color: #fff; font-size: 14.5px; font-weight: 700; white-space: nowrap; }
    .vx-buy-row.is-total { background: rgba(127, 211, 32, .08); }
    .vx-buy-row.is-total b { color: #a4ec55; }
    .vx-buy-acts { display: flex; gap: 10px; margin-top: 18px; }
    .vx-buy-acts .btn { height: 46px; border-radius: 13px; font-weight: 800; display: flex; align-items: center; justify-content: center; gap: 7px; }
    .vx-buy-acts #vxConfirmBtn { flex: 1 1 auto; min-width: 0; }
    .vx-buy .vx-buy-cancel { flex: 0 0 96px; color: #c6d5ea !important; background: rgba(255, 255, 255, .07) !important; border: 1px solid rgba(255, 255, 255, .16) !important; }
    .vx-buy .vx-warn.show { display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 8px; margin-top: 12px; text-align: left; }
    .vx-buy-acts .btn { padding: 0 10px; line-height: 1.2; }

    /* payment done: seal pops in, tick draws itself, waves spread once or twice */
    .vx-paid .modal-content { padding-top: 38px; }
    .vx-paid-ic { position: relative; width: 112px; height: 112px; margin: 0 auto 20px; }
    .vx-paid-ic svg { position: relative; display: block; width: 100%; height: 100%; overflow: visible; filter: drop-shadow(0 8px 20px rgba(30, 190, 100, .5)); }
    .vx-paid-seal { fill: #1fb865; stroke: #1fb865; stroke-width: 6; stroke-linejoin: round; transform-origin: 50px 50px; }
    .vx-paid-tick { fill: none; stroke: #fff; stroke-width: 8.5; stroke-linecap: round; stroke-linejoin: round; stroke-dasharray: 1; stroke-dashoffset: 0; }
    .vx-paid-wave { position: absolute; inset: 6px; border-radius: 50%; background: rgba(31, 184, 101, .4); opacity: 0; }
    .vx-paid-ok { display: block; color: #4be08f; font-size: 14px; font-weight: 700; }
    .vx-paid .vx-buy-amt { margin: 4px 0 2px; font-size: 42px; }
    .vx-paid .vx-buy-title { font-size: 16px; color: #dbe8fa; }
    .vx-paid .vx-buy-acts { margin-top: 24px; }
    .vx-paid .vx-buy-acts .btn { flex: 1 1 0; min-width: 0; }
    .vx-paid.show .vx-paid-seal { animation: vxSeal .6s cubic-bezier(.2, 1.5, .4, 1) .1s both; }
    .vx-paid.show .vx-paid-tick { animation: vxTick .38s ease-out .55s both; }
    .vx-paid.show .vx-paid-wave { animation: vxWave 1.5s ease-out .45s 2; }
    .vx-paid.show .vx-paid-wave.is-2 { animation-delay: .8s; }
    .vx-paid.show .vx-paid-text { animation: vxRise .45s ease-out .7s both; }
    @keyframes vxSeal { from { transform: scale(0) rotate(-120deg); } to { transform: none; } }
    @keyframes vxTick { from { stroke-dashoffset: 1; opacity: 0; } 5% { opacity: 1; } to { stroke-dashoffset: 0; opacity: 1; } }
    @keyframes vxWave { from { opacity: .8; transform: scale(.85); } to { opacity: 0; transform: scale(1.75); } }
    @keyframes vxRise { from { opacity: 0; transform: translateY(12px); } to { opacity: 1; transform: none; } }
    @media (prefers-reduced-motion: reduce) { .vx-paid.show * { animation: none !important; } }
    @media (max-width: 359.98px) { .vx-buy .modal-content { padding: 22px 15px 16px; } .vx-buy .vx-buy-cancel { flex-basis: 78px; } .vx-buy-acts .btn { font-size: 14px; } }
    @media (prefers-reduced-motion: reduce) { .vx-buy .modal-content { animation: none; } }

    .vx-modal .modal-content { background: linear-gradient(160deg, #0b2865, #061747 75%); border: 1px solid rgba(56, 189, 248, .4); border-radius: 18px; color: #DCE8F7; box-shadow: 0 24px 60px rgba(0, 0, 0, .55); }
    .vx-modal .modal-header, .vx-modal .modal-footer { border-color: rgba(56, 189, 248, .18); }
    .vx-modal .modal-title { color: #fff; font-weight: 800; }
    .vx-modal .btn-close { filter: invert(1) grayscale(1); }
    .vx-pay-big { text-align: center; padding: .4rem 0 1rem; }
    .vx-pay-big > span { display: block; color: #9bb5d9; font-size: .78rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; }
    .vx-pay-big b { display: block; color: #fff; font-size: 2.4rem; font-weight: 800; line-height: 1.15; }
    .vx-kv { display: flex; justify-content: space-between; gap: 1rem; padding: .5rem 0; border-bottom: 1px dashed rgba(56, 189, 248, .18); font-size: .88rem; }
    .vx-kv:last-child { border-bottom: 0; }
    .vx-kv > span { color: #9bb5d9; }
    .vx-kv b { color: #fff; text-align: right; }
    .vx-split { margin-top: .9rem; padding: .8rem .9rem; border-radius: 12px; background: rgba(8, 21, 47, .6); border: 1px solid rgba(56, 189, 248, .18); }
    .vx-split h6 { color: #9bdfff; font-size: .76rem; font-weight: 800; text-transform: uppercase; letter-spacing: .06em; margin: 0 0 .35rem; }
    .vx-split .vx-kv { font-size: .8rem; padding: .32rem 0; }
    .vx-warn { display: none; margin-top: .9rem; padding: .75rem .9rem; border-radius: 12px; background: rgba(255, 132, 148, .1); border: 1px solid rgba(255, 132, 148, .45); color: #FFB3BD; font-size: .85rem; }
    .vx-warn.show { display: block; }
    .vx-success-icon { width: 74px; height: 74px; margin: .3rem auto 1rem; border-radius: 50%; display: grid; place-items: center; font-size: 2.2rem; color: #00D99A; background: rgba(0, 217, 154, .14); border: 2px solid rgba(0, 217, 154, .5); }
    .vx-modal .modal-footer .btn { font-weight: 800; border-radius: 10px; }

    @media (max-width: 575.98px) {
        .vx-pay-big b { font-size: 2rem; }
    }
</style>
@endsection

@section('content')
<div class="pc-container">
    <div class="pc-content vx-page">

        <div class="vx-sec-head">
            <div class="vx-sec-title">
                <span class="vx-sec-ic"><i class="ti ti-layout-grid"></i></span>
                <div>
                    <div class="vx-sec-name">Activate Slot</div>
                    <div class="vx-sec-sub">Buy slots one by one, $10 to $50,000</div>
                </div>
            </div>
        </div>

        @if($walletMode)
        <div class="vx-fbar" id="vxDemoWallet">
            <div class="vx-fbar-bal">
                <span class="vx-ic vx-cyan"><i class="ti ti-wallet"></i></span>
                <div><small>Mock USDT</small><b id="vxMockBalance">{{ number_format($mockBalance, 2) }}</b></div>
            </div>
            <div class="vx-fbar-get">
                <input type="number" id="vxFaucetAmount" min="1" max="{{ (int) $faucetMax }}" step="1" value="{{ (int) $faucetDefault }}" aria-label="Mock USDT amount, maximum {{ number_format($faucetMax, 0) }}">
                <button type="button" class="btn btn-primary" id="vxFaucetBtn"><i class="ti ti-droplet"></i> Get Mock USDT</button>
            </div>
        </div>
        @endif

        <div class="vx-slot-grid mb-3" id="vxSlots">
            @foreach($progress['slots'] as $slot)
                @php
                    $state = $slot->state; // purchased | ready | locked
                    $tx = $state === 'purchased' ? ($bySlot->get($slot->slot_number) ?? null) : null;
                    $txUrl = $tx && $explorerTxUrl && in_array($tx->payment_mode, ['chain', 'onchain'], true) ? $explorerTxUrl.explode('#', $tx->tx_hash)[0] : '';
                @endphp
                <div class="vx-slot is-{{ $state }} tier-{{ (int) ceil($slot->slot_number / 5) }}">
                    <div class="vx-slot-top">
                        <span class="vx-slot-no">SLOT {{ $slot->slot_number }}</span>
                        <span class="vx-slot-badge" title="{{ $state === 'purchased' ? 'Active' : ($state === 'ready' ? 'Available now' : 'Locked') }}"><i class="ti ti-{{ $state === 'purchased' ? 'check' : ($state === 'ready' ? 'bolt' : 'lock') }}"></i></span>
                    </div>
                    <div class="vx-slot-amount"><sup>$</sup>{{ number_format($slot->amount, 0) }}</div>

                    @if($state === 'purchased')
                        <div class="vx-slot-stat">
                            <span title="Places filled in your tree"><i class="ti ti-users"></i> {{ $slot->filled }}/30</span>
                            <span title="Rebirths"><i class="ti ti-refresh"></i> {{ $slot->rebirths }}</span>
                        </div>
                        <div class="vx-progress"><span style="width: {{ min(100, round($slot->filled / 30 * 100)) }}%"></span></div>
                        <div class="vx-slot-acts">
                            <a href="{{ URL::to('/') }}/slot-tree?slot={{ $slot->slot_number }}" class="btn">Tree</a>
                            @if($txUrl !== '')
                                <a href="{{ $txUrl }}" target="_blank" rel="noopener" class="btn is-tx" title="View transaction" aria-label="View transaction of Slot {{ $slot->slot_number }}"><i class="ti ti-external-link"></i></a>
                            @endif
                        </div>
                    @elseif($state === 'ready')
                        <button type="button" class="btn vx-activate-btn" data-slot="{{ $slot->slot_number }}" data-amount="{{ $slot->amount }}"><i class="ti ti-bolt"></i> Buy Now</button>
                    @endif
                </div>
            @endforeach
        </div>

    </div>
</div>

{{-- Step 3: confirm & pay --}}
<div class="modal fade vx-modal vx-buy" id="vxConfirmModal" tabindex="-1" aria-labelledby="vxConfirmTitle" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            <div class="vx-buy-ic"><i class="ti ti-bolt"></i></div>
            <h5 class="vx-buy-title" id="vxConfirmTitle">Activate Slot <span data-vx="slot"></span></h5>
            <div class="vx-buy-amt">$<span data-vx="amount"></span></div>
            @if($walletMode)
                <div class="vx-buy-rows">
                    <div class="vx-buy-row">
                        <span class="vx-ic vx-cyan"><i class="ti ti-wallet"></i></span>
                        <span>Balance now</span><b><span data-vx="balance"></span> USDT</b>
                    </div>
                    <div class="vx-buy-row">
                        <span class="vx-ic vx-red"><i class="ti ti-arrow-up-right"></i></span>
                        <span>Slot price</span><b>&minus;<span data-vx="amount"></span> USDT</b>
                    </div>
                    <div class="vx-buy-row is-total">
                        <span class="vx-ic vx-lime"><i class="ti ti-circle-check"></i></span>
                        <span>Balance after</span><b><span data-vx="after"></span> USDT</b>
                    </div>
                </div>
            @endif
            <div class="vx-warn" id="vxConfirmWarn">
                <span>You need <b><span data-vx="short"></span> USDT</b> more.</span>
                <button type="button" class="btn btn-sm btn-warning fw-bold" id="vxTopUpBtn"><i class="ti ti-droplet"></i> Add <span data-vx="short2"></span> {{ $chainMode ? 'Mock' : 'Demo' }} USDT</button>
            </div>
            <div class="vx-buy-acts">
                <button type="button" class="btn vx-buy-cancel" data-bs-dismiss="modal">Cancel</button>
                <button type="button" class="btn btn-primary" id="vxConfirmBtn"><i class="ti ti-shield-check"></i> Confirm &amp; Pay</button>
            </div>
        </div>
    </div>
</div>

{{-- Step 4: done --}}
<div class="modal fade vx-modal vx-buy vx-paid" id="vxSuccessModal" tabindex="-1" aria-labelledby="vxPaidTitle" aria-hidden="true" data-bs-backdrop="static">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="vx-paid-ic" aria-hidden="true">
                <span class="vx-paid-wave"></span><span class="vx-paid-wave is-2"></span>
                <svg viewBox="0 0 100 100">
                    <path class="vx-paid-seal" d="M50 4 L59.3 10.2 L70.3 8.4 L76.9 17.4 L87.6 20.4 L89.1 31.4 L96.8 39.4 L93 50 L96.8 60.6 L89.1 68.6 L87.6 79.6 L76.9 82.6 L70.3 91.6 L59.3 89.8 L50 96 L40.7 89.8 L29.7 91.6 L23.1 82.6 L12.4 79.6 L10.9 68.6 L3.2 60.6 L7 50 L3.2 39.4 L10.9 31.4 L12.4 20.4 L23.1 17.4 L29.7 8.4 L40.7 10.2 Z"/>
                    <path class="vx-paid-tick" pathLength="1" d="M31 51.5 L44.5 65 L70 37.5"/>
                </svg>
            </div>
            <div class="vx-paid-text">
                <span class="vx-paid-ok">Payment successful</span>
                <div class="vx-buy-amt">$<span data-vx="amount"></span></div>
                <h4 class="vx-buy-title" id="vxPaidTitle">Slot <span data-vx="okslot"></span> Activated!</h4>
            </div>
            <div class="vx-buy-acts">
                <a class="btn vx-buy-cancel" id="vxOkTree" href="#"><i class="ti ti-sitemap"></i> Slot Tree</a>
                <button type="button" class="btn btn-primary" id="vxOkContinue">Done</button>
            </div>
        </div>
    </div>
</div>
@endsection

@section('jscontent')
<script>
    window.veyrixSlot = {
        receiveWallet: @json($receiveWallet),
        usdtAddress: @json($usdtAddress),
        decimals: {{ (int) $usdtDecimals }},
        chainId: {{ (int) $chainId }},
        memberWallet: @json($memberWallet),
        mode: @json($chainMode ? 'chain' : ($demoMode ? 'demo' : 'onchain')),
        balance: {{ (float) $mockBalance }},
        faucetMax: {{ (float) $faucetMax }},
        directPercent: {{ (float) $directPercent }},
        levelPercents: @json((object) $levelPercents),
        placement: @json($placement),
        treeUrl: @json(URL::to('/').'/slot-tree'),
        submitUrl: @json(URL::to('/').'/process-veyrix-slot-purchase'),
        faucetUrl: @json(URL::to('/').'/process-veyrix-mock-usdt-faucet')
    };
</script>
<script src="{{ URL::to('/') }}/assets/js/users/veyrix-slot.0.1.js?v=9"></script>
@endsection
