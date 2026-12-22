@extends('users.master')

@section('extra')
@include('users.veyrix.partials.styles')
<style>
    .vxt-select { height: 40px; max-width: 170px; padding: 0 12px; border-radius: 12px; font-size: 13.5px; font-weight: 700; background: #08152F !important; color: #fff !important; border: 1px solid rgba(0, 210, 255, .4) !important; }
    .vxt-cycles { display: flex; gap: 7px; margin: 0 0 12px; overflow-x: auto; padding-bottom: 2px; }
    .vxt-cycles a { flex: 0 0 auto; padding: 6px 14px; border-radius: 99px; font-size: 12.5px; font-weight: 700; line-height: 1.4; color: #c3d3ea !important; text-decoration: none; background: rgba(255, 255, 255, .05); border: 1px solid rgba(255, 255, 255, .12); }
    .vxt-cycles a.active { color: #fff !important; background: linear-gradient(100deg, #2d73ff, #00c0f5); border-color: transparent; }

    .vxt-card { margin: 0 0 22px; padding: 18px 20px; border-radius: 20px; border: 1.5px solid transparent; box-shadow: 0 12px 30px rgba(3, 6, 15, .55);
        background: radial-gradient(circle at 50% 0, rgba(0, 190, 255, .16), transparent 45%) padding-box, linear-gradient(165deg, #0a1a3a, #060c1d 75%) padding-box,
            conic-gradient(from var(--vx-ang), rgba(45, 115, 255, .28) 0 55%, #2d73ff 70%, #00d2ff 84%, #b6ff5c 94%, #fff 97%, rgba(45, 115, 255, .28) 100%) border-box; animation: vx-run 7s linear infinite; }

    .vxt-prog { display: grid; grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px 26px; margin-bottom: 22px; }
    .vxt-prog div > span { display: flex; justify-content: space-between; gap: 8px; margin-bottom: 6px; color: #a9bdd8; font-size: 12.5px; font-weight: 600; }
    .vxt-prog b { color: #fff; font-weight: 800; }
    .vxt-prog em { display: block; height: 6px; border-radius: 99px; overflow: hidden; background: rgba(255, 255, 255, .1); }
    .vxt-prog em i { display: block; height: 100%; border-radius: 99px; background: linear-gradient(90deg, #2d73ff, #00d2ff); }
    .vxt-prog .is-gold em i { background: linear-gradient(90deg, #f0a830, #ffd76a); }

    /* tree */
    .vxt-row { display: grid; }
    .vxt-cell { display: flex; flex-direction: column; align-items: center; min-width: 0; }
    .vxt-link { display: block; width: 100%; height: 26px; overflow: visible; }
    .vxt-link path { fill: none; stroke: rgba(130, 160, 205, .22); stroke-width: 1.5; stroke-dasharray: 3 4; vector-effect: non-scaling-stroke; }
    .vxt-link path.on { stroke: #27a9ff; stroke-dasharray: none; filter: drop-shadow(0 0 3px rgba(0, 190, 255, .7)); }
    .vxt-node { position: relative; width: min(var(--s), 90%); aspect-ratio: 1; padding: 0; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 800; font-size: calc(var(--s) * .38); line-height: 1; color: #fff; }
    .vxt-node i { line-height: 1; }
    span.vxt-node { border: 1.5px dashed rgba(130, 160, 205, .32); background: rgba(5, 11, 32, .5); }
    .vxt-node.is-team, .vxt-node.is-me { border: 0; background: linear-gradient(145deg, #2d73ff, #00c8ff); box-shadow: 0 0 14px rgba(0, 170, 255, .45); }
    .vxt-node.is-direct { border: 0; background: linear-gradient(145deg, #3fae2a, #9be03a); box-shadow: 0 0 14px rgba(127, 211, 32, .45); }
    .vxt-node.is-fund { border: 0; background: linear-gradient(145deg, #e08a12, #ffd25e); box-shadow: 0 0 14px rgba(255, 180, 60, .45); }
    .vxt-node.is-me { box-shadow: 0 0 0 4px #081530, 0 0 0 6px #00d2ff, 0 0 30px rgba(0, 200, 255, .6); }
    button.vxt-node { cursor: pointer; transition: transform .15s; }
    button.vxt-node:hover { transform: scale(1.08); }
    button.vxt-node::after { content: ""; position: absolute; inset: -6px -2px; }
    button.vxt-node.sel, button.vxt-node:focus-visible { outline: 2px solid #fff; outline-offset: 2px; }
    .vxt-id { margin-top: 5px; max-width: 100%; color: #d3e1f5; font-size: 11.5px; font-weight: 700; line-height: 1.2; white-space: nowrap; }
    .vxt-me-name { margin-top: 10px; color: #fff; font-size: 14px; font-weight: 800; line-height: 1.2; }
    /* every level has the same circle size; a screen narrower than the tree scrolls sideways */
    .vxt-scroll { overflow-x: auto; margin: 0 -8px; padding: 8px 8px 10px; -webkit-overflow-scrolling: touch; overscroll-behavior-x: contain; scrollbar-width: thin; scrollbar-color: #1f7fd6 rgba(255, 255, 255, .08); }
    .vxt-scroll::-webkit-scrollbar { height: 5px; }
    .vxt-scroll::-webkit-scrollbar-track { background: rgba(255, 255, 255, .08); border-radius: 9px; }
    .vxt-scroll::-webkit-scrollbar-thumb { background: #1f7fd6; border-radius: 9px; }
    .vxt-wide { --s: 46px; min-width: 928px; }
    .vxt-hint { display: none; align-items: center; justify-content: center; gap: 6px; margin: 0 0 4px; color: #8fb6dc; font-size: 12px; font-weight: 600; }
    .vxt-hint.show { display: flex; }

    .vxt-info { display: none; align-items: center; gap: 12px; margin-top: 18px; padding: 11px 14px; border-radius: 14px; background: rgba(2, 6, 20, .6); border: 1px solid rgba(0, 210, 255, .3); }
    .vxt-info.show { display: flex; }
    .vxt-info .vxt-node { --s: 38px; flex: 0 0 38px; width: 38px; }
    .vxt-info div { min-width: 0; flex: 1; }
    .vxt-info b { display: block; color: #fff; font-size: 14px; line-height: 1.3; }
    .vxt-info small { display: block; color: #a9bdd8; font-size: 12px; line-height: 1.35; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .vxt-info > span:last-child { flex: 0 0 auto; color: #22d3ee; font-size: 14px; font-weight: 800; text-align: right; }
    .vxt-legend { display: flex; flex-wrap: wrap; justify-content: center; gap: 6px 18px; margin-top: 18px; color: #a9bdd8; font-size: 12px; font-weight: 600; }
    .vxt-legend span { display: inline-flex; align-items: center; gap: 6px; }
    .vxt-legend i { width: 11px; height: 11px; border-radius: 50%; }

    /* level income */
    .vxt-lv { margin-bottom: 10px; border-radius: 16px; overflow: hidden; background: rgba(9, 20, 45, .88); border: 1px solid rgba(0, 210, 255, .2); }
    .vxt-lv summary { display: flex; align-items: center; gap: 13px; padding: 12px 14px; cursor: pointer; list-style: none; }
    .vxt-lv summary::-webkit-details-marker { display: none; }
    .vxt-lv.is-none summary { cursor: default; }
    .vxt-lv-no { flex: 0 0 40px; height: 40px; border-radius: 12px; display: flex; align-items: center; justify-content: center; color: #5fe3ff; font-size: 14px; font-weight: 800; background: rgba(0, 190, 255, .13); border: 1px solid rgba(0, 210, 255, .35); }
    .vxt-lv-t { flex: 1; min-width: 0; }
    .vxt-lv-t b { display: block; color: #fff; font-size: 14.5px; line-height: 1.3; }
    .vxt-lv-t small { color: #a0b4d0; font-size: 12px; line-height: 1.3; }
    .vxt-lv-a { color: #9bea4b; font-size: 16px; font-weight: 800; text-align: right; line-height: 1.25; }
    .vxt-lv-a small { display: block; color: #ffc861; font-size: 11.5px; font-weight: 600; }
    .vxt-lv.is-none .vxt-lv-a { color: #71839f; }
    .vxt-lv summary > .ti { color: #8ba3c6; font-size: 17px; transition: transform .2s; }
    .vxt-lv[open] summary > .ti { transform: rotate(180deg); }
    .vxt-lv.is-none summary > .ti { visibility: hidden; }
    .vxt-mem { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 0 26px; max-height: 300px; overflow-y: auto; padding: 4px 16px 12px; border-top: 1px solid rgba(120, 170, 230, .15); }
    .vxt-mem div { display: flex; align-items: center; justify-content: space-between; gap: 10px; padding: 9px 0; border-bottom: 1px solid rgba(120, 170, 230, .1); color: #dbe7f8; font-size: 13.5px; font-weight: 600; }
    .vxt-mem b { color: #9bea4b; font-weight: 800; }
    .vxt-mem b.is-fund { color: #ffc861; }

    .vxt-empty { padding: 38px 16px; text-align: center; color: #c3d3ea; }
    .vxt-empty > i { display: block; margin-bottom: 10px; color: #22d3ee; font-size: 40px; line-height: 1; }
    .vxt-empty .btn { margin-top: 16px; border-radius: 12px; font-weight: 800; }

    @media (max-width: 575.98px) {
        .vxt-card { padding: 15px 9px 16px; }
        .vxt-prog { padding: 0 5px; gap: 10px 16px; margin-bottom: 18px; }
        .vxt-prog div > span { font-size: 12px; }
    }
    @media (prefers-reduced-motion: reduce) { .vxt-card { animation: none; } }
</style>
@endsection

@section('content')
@php
    $label = fn ($u) => !$u ? '—' : ($u->system_id ? (string) $u->system_id : obscureAddress(explode('-', (string) $u->username)[0]));
    $pct = fn ($lv) => rtrim(rtrim(number_format((float) ($levelPercents[$lv] ?? 0), 2), '0'), '.');
    // Level 4, filled 12th to 16th: their 20% goes to the rebirth fund.
    $l4Order = collect($levels[4] ?? [])->filter()->sortBy('id')->values()->pluck('id')->flip();
@endphp
<div class="pc-container">
    <div class="pc-content vx-page">

        <div class="vx-sec-head">
            <div class="vx-sec-title">
                <span class="vx-sec-ic"><i class="ti ti-sitemap"></i></span>
                <div>
                    <div class="vx-sec-name">Slot Tree</div>
                    <div class="vx-sec-sub">Your 4 levels, 30 places</div>
                </div>
            </div>
            @if($progress['current_slot'] > 0)
                <form method="get">
                    <select name="slot" class="vxt-select" aria-label="Choose slot" onchange="this.form.submit()">
                        @foreach($progress['slots'] as $s)
                            @if($s->state === 'purchased')
                                <option value="{{ $s->slot_number }}" @selected($s->slot_number === $slotNumber)>Slot {{ $s->slot_number }} · ${{ number_format($s->amount, 0) }}</option>
                            @endif
                        @endforeach
                    </select>
                </form>
            @endif
        </div>

        @if($root === null)
            <div class="vxt-card vxt-empty">
                <i class="ti ti-sitemap"></i>
                Slot {{ $slotNumber }} is not active yet.
                <div><a href="{{ URL::to('/') }}/slots" class="btn btn-primary"><i class="ti ti-bolt"></i> Activate Slot</a></div>
            </div>
        @else
            @if($nodes->count() > 1)
                <div class="vxt-cycles">
                    @foreach($nodes as $n)
                        <a href="?slot={{ $slotNumber }}&id={{ $n->id }}" class="{{ $n->id === $root->id ? 'active' : '' }}">{{ $n->source === 'rebirth' ? 'Rebirth' : 'Tree' }} {{ $n->cycle }}{{ $n->status === 'completed' ? ' ✓' : '' }}</a>
                    @endforeach
                </div>
            @endif

            @php
                $rebirthNeeded = max(1, $lastLevelCapacity - ($rebirthFrom - 1));
                $rebirthFilled = min($rebirthNeeded, max(0, (int) $root->level4_count - ($rebirthFrom - 1)));
            @endphp
            <div class="vxt-card" id="vxTree">
                <div class="vxt-prog">
                    <div><span>Places filled <b>{{ $root->filled_count }}/{{ $capacity }}</b></span><em><i style="width: {{ min(100, $root->filled_count / max(1, $capacity) * 100) }}%"></i></em></div>
                    <div class="is-gold"><span>Rebirth <b>{{ $rebirthFilled }}/{{ $rebirthNeeded }}</b></span><em><i style="width: {{ $rebirthFilled / $rebirthNeeded * 100 }}%"></i></em></div>
                </div>

                <div class="vxt-hint" id="vxTreeHint"><i class="ti ti-arrow-left"></i> Swipe to see all <i class="ti ti-arrow-right"></i></div>
                <div class="vxt-scroll" id="vxTreeScroll" tabindex="0" role="group" aria-label="Slot tree">
                <div class="vxt-wide">
                <div class="vxt-cell">
                    <span class="vxt-node is-me" style="--s: 60px"><i class="ti ti-user"></i></span>
                    <span class="vxt-me-name">You</span>
                </div>

                @foreach($levels as $lvl => $row)
                    @php $row = array_values($row); $n = count($row); @endphp
                    <svg class="vxt-link" viewBox="0 0 100 26" preserveAspectRatio="none" aria-hidden="true">
                        @foreach($row as $i => $pos)
                            @php $cx = round(($i + .5) / $n * 100, 3); $px = round((intdiv($i, 2) + .5) / ($n / 2) * 100, 3); @endphp
                            <path class="{{ $pos ? 'on' : '' }}" d="M{{ $px }} 2 C{{ $px }} 16 {{ $cx }} 8 {{ $cx }} 23"/>
                        @endforeach
                    </svg>
                    <div class="vxt-row vxt-l{{ $lvl }}" style="grid-template-columns: repeat({{ $n }}, minmax(0, 1fr))">
                        @foreach($row as $pos)
                            <div class="vxt-cell">
                                @if($pos)
                                    @php
                                        $u = $pos->user;
                                        $isDirect = $u && (int) $u->referral_id === (int) $root->user_id;
                                        $isFund = $lvl === 4 && (($l4Order[$pos->id] ?? -1) + 1) >= $rebirthFrom;
                                        $name = trim((string) ($u->firstname ?? ''));
                                        $notes = 'Level '.$lvl.($isDirect ? ' · Your direct' : '').($pos->source === 'rebirth' ? ' · Rebirth ID' : '');
                                    @endphp
                                    <button type="button" class="vxt-node {{ $isFund ? 'is-fund' : ($isDirect ? 'is-direct' : 'is-team') }}" aria-label="ID {{ $label($u) }}, {{ $notes }}"
                                        data-name="{{ ($name !== '' ? $name.' · ' : '') }}ID {{ $label($u) }}" data-notes="{{ $notes }}" data-get="{{ $isFund ? 'Rebirth fund' : ($isDirect ? '40% + ' : '').$pct($lvl).'%' }}">@if($name !== ''){{ mb_strtoupper(mb_substr($name, 0, 1)) }}@else<i class="ti ti-user"></i>@endif</button>
                                    <span class="vxt-id">{{ $label($u) }}</span>
                                @else
                                    <span class="vxt-node" title="Empty place"></span>
                                @endif
                            </div>
                        @endforeach
                    </div>
                @endforeach

                </div>
                </div>

                <div class="vxt-info" id="vxTreeInfo" aria-live="polite">
                    <span class="vxt-node"></span>
                    <div><b></b><small></small></div>
                    <span></span>
                </div>
                <div class="vxt-legend">
                    <span><i style="background:#8fe03a"></i>Direct</span>
                    <span><i style="background:#2d9bff"></i>Team</span>
                    <span><i style="background:#ffbf47"></i>Rebirth fund</span>
                </div>
            </div>

            {{-- Income received from each level (after the 5% fee), from the commissions actually paid --}}
            @php
                $net = $network ?? collect();
                $got = fn ($c) => $c->ewalletLog ? (float) $c->ewalletLog->amount : (float) $c->amount;
            @endphp
            <div class="vx-sec-head">
                <div class="vx-sec-title">
                    <span class="vx-sec-ic"><i class="ti ti-cash"></i></span>
                    <div>
                        <div class="vx-sec-name">Level Income</div>
                        <div class="vx-sec-sub">Received in Slot {{ $slotNumber }}, after 5% fee</div>
                    </div>
                </div>
            </div>
            @for($lv = 1; $lv <= 4; $lv++)
                @php
                    $rows = $net->get($lv, collect());
                    $fund = (float) $rows->where('commission_type', 'rebirth')->sum('amount');
                @endphp
                <details class="vxt-lv {{ $rows->isEmpty() ? 'is-none' : '' }}">
                    <summary @if($rows->isEmpty()) onclick="return false" @endif>
                        <span class="vxt-lv-no">L{{ $lv }}</span>
                        <span class="vxt-lv-t"><b>Level {{ $lv }}</b><small>{{ $pct($lv) }}% · {{ $rows->count() }} {{ $rows->count() === 1 ? 'payment' : 'payments' }}</small></span>
                        <span class="vxt-lv-a">${{ number_format($rows->where('commission_type', '!=', 'rebirth')->sum($got), 2) }}@if($fund > 0)<small>${{ number_format($fund, 2) }} to rebirth</small>@endif</span>
                        <i class="ti ti-chevron-down"></i>
                    </summary>
                    @if($rows->isNotEmpty())
                        <div class="vxt-mem">
                            @foreach($rows as $c)
                                <div><span>ID {{ $label($c->fromUser) }}</span>@if($c->commission_type === 'rebirth')<b class="is-fund">${{ number_format((float) $c->amount, 2) }}</b>@else<b>+${{ number_format($got($c), 2) }}</b>@endif</div>
                            @endforeach
                        </div>
                    @endif
                </details>
            @endfor
        @endif

    </div>
</div>
@endsection

@section('jscontent')
<script>
(function () {
    // Narrow screen: open with "You" and the left branch in view, the rest by swiping.
    var sc = document.getElementById('vxTreeScroll');
    if (sc && sc.scrollWidth > sc.clientWidth + 4) {
        document.getElementById('vxTreeHint').classList.add('show');
        var w = sc.scrollWidth;
        sc.scrollLeft = Math.min(Math.max(w / 4 - 40, w / 2 + 48 - sc.clientWidth), w / 2);
    }
    // Tap a member in the tree: show who it is under the tree.
    var box = document.getElementById('vxTreeInfo'), last = null;
    if (!box) { return; }
    document.querySelectorAll('#vxTree button.vxt-node').forEach(function (b) {
        b.addEventListener('click', function () {
            if (last) { last.classList.remove('sel'); }
            if (last === b) { last = null; box.classList.remove('show'); return; }
            last = b; b.classList.add('sel');
            box.children[0].className = b.className.replace(' sel', '');
            box.children[0].innerHTML = b.innerHTML;
            box.querySelector('b').textContent = b.dataset.name;
            box.querySelector('small').textContent = b.dataset.notes;
            box.children[2].textContent = b.dataset.get;
            box.classList.add('show');
        });
    });
})();
</script>
@endsection
