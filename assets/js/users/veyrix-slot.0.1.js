/*
 * Veyrix "Activate Slot" page. Settings come from window.veyrixSlot.
 *   mode 'chain'   : the wallet pays the VeyrixCore contract (approve + buySlot),
 *                    then the server reads the purchase from the chain
 *   mode 'demo'    : paid from the Mock USDT demo wallet, server only
 *   mode 'onchain' : plain USDT transfer to receiveWallet, server verifies the hash
 */
(function ($) {
    "use strict";

    var S = window.veyrixSlot || {};
    var chain = S.mode === "chain";
    var busy = false;
    var current = { slot: 0, amount: 0 };

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
    function money(n) { return Number(n || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function put(key, text) { $('[data-vx="' + key + '"]').text(text); }
    function modal(id) { return bootstrap.Modal.getOrCreateInstance(document.getElementById(id)); }

    function errorText(err) {
        if (err && err.code === -32002) { return "Your wallet already has an open request. Please open it and finish that first."; }
        if (window.VeyrixChain) { return VeyrixChain.errorText(err); }
        if (err && err.code === 4001) { return "You rejected the request in your wallet."; }
        return String((err && err.message) || err || "Something went wrong. Please try again.").slice(0, 200);
    }

    function post(url, data) {
        return new Promise(function (resolve, reject) {
            $.ajax({
                type: "POST",
                url: url,
                data: $.extend({ _token: token }, data),
                dataType: "json",
                success: resolve,
                error: function (xhr) {
                    reject(new Error(xhr.status === 419 || xhr.status === 401
                        ? "Your session has expired. Please sign in again."
                        : "Could not reach the server. Please reload the page."));
                }
            });
        });
    }

    /** Runs one action at a time and puts the button's own label back afterwards. */
    async function withButton($btn, fn) {
        if (busy) { return; }
        busy = true;
        var html = $btn.html();
        var label = function (text) { $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>').append(document.createTextNode(text)); };
        $btn.prop("disabled", true);
        label("Please wait…");
        try {
            await fn(label);
        } catch (err) {
            erroralert(errorText(err));
        } finally {
            busy = false;
            $btn.prop("disabled", false).html(html);
        }
    }

    // ---------------------------------------------------------------- confirm box

    function fillConfirm() {
        var a = current.amount, used = 0;
        put("slot", current.slot);
        put("amount", money(a));
        put("amount2", money(a));
        put("balance", money(S.balance));
        put("after", money(Math.max(0, S.balance - a)));

        var direct = a * Number(S.directPercent || 0) / 100;
        used += direct;
        put("direct", money(direct));

        var p = S.placement && Number(S.placement.slot) === current.slot ? S.placement : null;
        $.each(S.levelPercents || {}, function (lvl, pct) {
            var part = a * Number(pct) / 100;
            var who = p && p.receivers ? p.receivers[lvl] : null;
            used += part;
            put("level" + lvl, money(part));
            put("receiver" + lvl, who ? who + (p && Number(p.sponsorLevel) === Number(lvl) ? " (your sponsor)" : "") : "company (no upline)");
        });
        put("rest", money(a - used));

        var short = S.mode === "onchain" ? 0 : Math.max(0, a - S.balance);
        put("short", money(short));
        put("short2", money(Math.ceil(short)));
        $("#vxConfirmWarn").toggleClass("show", short > 0);
        $("#vxConfirmBtn").prop("disabled", short > 0);
    }

    $(document).on("click", ".vx-activate-btn", function () {
        if (busy) { return; }
        current = { slot: Number($(this).data("slot")), amount: Number($(this).data("amount")) };
        fillConfirm();
        modal("vxConfirmModal").show();
    });

    // ---------------------------------------------------------------- payment

    function done(slot, message) {
        put("okslot", slot);
        put("okmsg", message || "");
        $("#vxOkTree").attr("href", S.treeUrl + "?slot=" + slot);
        modal("vxConfirmModal").hide();
        modal("vxSuccessModal").show();
    }

    // 'onchain' mode only: a sent payment is remembered until the server has
    // accepted it, so a closed page never means paying twice.
    var PENDING = "veyrix_pending_" + String(S.memberWallet || "").toLowerCase();
    function pending(value) {
        try {
            if (value === undefined) { return JSON.parse(localStorage.getItem(PENDING) || "null"); }
            if (value === null) { localStorage.removeItem(PENDING); } else { localStorage.setItem(PENDING, JSON.stringify(value)); }
        } catch (e) { /* storage blocked */ }
        return null;
    }

    /** Tell the server about the paid transaction; wait while it has not seen it yet. */
    async function confirmOnServer(slot, hash) {
        var res = {};
        for (var i = 0; i < 15; i++) {
            res = await post(S.submitUrl, { slot: slot, hash: hash });
            if (res.success) { return res; }
            var wait = res.pending || ["pending", "not_found", "log_lag"].indexOf(res.reason_code) !== -1;
            if (!wait) { break; }
            await sleep(3000);
        }
        throw new Error(res.error || "Payment sent, but not confirmed yet. Reload the page in a minute.");
    }

    // Networks the wallet may not know yet ('onchain' mode pays on BNB Smart Chain).
    var NETWORKS = {
        56: { chainName: "BNB Smart Chain", rpcUrls: ["https://bsc-dataseed.binance.org"], blockExplorerUrls: ["https://bscscan.com"], symbol: "BNB" },
        97: { chainName: "BNB Smart Chain Testnet", rpcUrls: ["https://data-seed-prebsc-1-s1.binance.org:8545"], blockExplorerUrls: ["https://testnet.bscscan.com"], symbol: "tBNB" }
    };

    async function useNetwork() {
        var id = Number(S.chainId), want = "0x" + id.toString(16), net = NETWORKS[id];
        try {
            await window.ethereum.request({ method: "wallet_switchEthereumChain", params: [{ chainId: want }] });
        } catch (err) {
            var unknown = err && (err.code === 4902 || /Unrecognized chain/i.test(String(err.message)));
            if (!unknown || !net) { throw err; }
            await window.ethereum.request({
                method: "wallet_addEthereumChain",
                params: [{
                    chainId: want, chainName: net.chainName, rpcUrls: net.rpcUrls, blockExplorerUrls: net.blockExplorerUrls,
                    nativeCurrency: { name: net.symbol, symbol: net.symbol, decimals: 18 }
                }]
            });
        }
        // Some wallets add a network without switching to it: never pay on the wrong one.
        var now = await window.ethereum.request({ method: "eth_chainId" });
        if (String(now).toLowerCase() !== want) { throw new Error("Please switch your wallet to " + (net ? net.chainName : "chain " + id) + " and try again."); }
    }

    async function sendUsdt(amount) {
        if (!window.ethereum) { throw new Error("No wallet found. Please install MetaMask."); }
        if (!/^0x[0-9a-fA-F]{40}$/.test(String(S.receiveWallet)) || !/^0x[0-9a-fA-F]{40}$/.test(String(S.usdtAddress))) {
            throw new Error("Payment is not available right now. Please try again later.");
        }
        var list = await window.ethereum.request({ method: "eth_requestAccounts" });
        var from = String((list && list[0]) || "").toLowerCase();
        if (from !== String(S.memberWallet).toLowerCase()) {
            throw new Error("Please select your registered wallet " + obscureAddress(String(S.memberWallet)) + " in your wallet app.");
        }
        await useNetwork();
        var parts = String(amount).split("."), dec = Number(S.decimals || 18);
        var units = BigInt(parts[0] + ((parts[1] || "") + "0".repeat(dec)).slice(0, dec));
        var data = "0xa9059cbb" + String(S.receiveWallet).slice(2).toLowerCase().padStart(64, "0") + units.toString(16).padStart(64, "0");
        return window.ethereum.request({ method: "eth_sendTransaction", params: [{ from: from, to: S.usdtAddress, data: data }] });
    }

    var STEPS = { register: "Join the contract in your wallet…", approve: "Approve USDT in your wallet…", buy: "Confirm the payment in your wallet…" };

    $("#vxConfirmBtn").on("click", function () {
        var slot = current.slot, amount = current.amount;
        withButton($(this), async function (label) {
            var res;
            if (chain) {
                var from = await VeyrixChain.connect(S.memberWallet);
                var hash = await VeyrixChain.buySlot(from, slot, function (step) { label(STEPS[step] || "Please wait…"); });
                label("Paid. Updating your panel…");
                res = await confirmOnServer(slot, hash);
            } else if (S.mode === "demo") {
                res = await post(S.submitUrl, { slot: slot });
                if (!res.success) { throw new Error(res.error); }
            } else {
                var old = pending();
                if (!old || Number(old.slot) !== slot) {
                    old = { slot: slot, hash: await sendUsdt(amount) };
                    pending(old);
                }
                label("Payment sent. Waiting for confirmation…");
                res = await finishOnchain(old);
            }
            done(slot, res.message);
        });
    });

    async function finishOnchain(p) {
        for (var i = 0; i < 60; i++) {
            var res = await post(S.submitUrl, { slot: p.slot, hash: p.hash });
            if (res.success) { pending(null); return res; }
            if (["pending", "not_found", "log_lag"].indexOf(res.reason_code) === -1) {
                if (["reverted", "used", "amount_mismatch"].indexOf(res.reason_code) !== -1) { pending(null); }
                throw new Error(res.error);
            }
            await sleep(5000);
        }
        throw new Error("Payment sent, but not confirmed yet. Do not pay again; reload the page later.");
    }

    $("#vxOkContinue").on("click", function () { window.location.reload(); });

    // ---------------------------------------------------------------- test USDT

    async function addUsdt(amount) {
        amount = Math.floor(Number(amount));
        if (!(amount > 0)) { throw new Error("Enter an amount."); }
        if (amount > Number(S.faucetMax)) { throw new Error("Maximum " + money(S.faucetMax) + " per click."); }
        if (chain) {
            var from = await VeyrixChain.connect(S.memberWallet);
            await VeyrixChain.faucet(from, amount);
            S.balance = VeyrixChain.fromUnits(await VeyrixChain.usdtBalance(from));
        } else {
            var res = await post(S.faucetUrl, { amount: amount });
            if (!res.success) { throw new Error(res.error); }
            S.balance = Number(res.balance);
        }
        $("#vxMockBalance").text(money(S.balance));
    }

    $("#vxFaucetBtn").on("click", function () {
        withButton($(this), async function (label) {
            if (chain) { label("Confirm in your wallet…"); }
            await addUsdt($("#vxFaucetAmount").val());
            successalert(money(S.balance) + " Mock USDT in your wallet now.");
            setTimeout(function () { window.location.reload(); }, 1500);
        });
    });
    $(".vx-quick-amt").on("click", function () { $("#vxFaucetAmount").val($(this).data("amount")); });

    // Top-up inside the confirm box: add what is missing and stay in the box.
    $("#vxTopUpBtn").on("click", function () {
        var $btn = $(this);
        withButton($btn, async function (label) {
            if (chain) { label("Confirm in your wallet…"); }
            await addUsdt(Math.min(Number(S.faucetMax), Math.ceil(current.amount - S.balance)));
        }).then(fillConfirm);
    });

    // A payment from an earlier visit that the server has not accepted yet.
    if (S.mode === "onchain" && pending()) {
        finishOnchain(pending()).then(function (res) {
            successalert(res.message);
            setTimeout(function () { window.location.reload(); }, 2000);
        }).catch(function (err) { erroralert(errorText(err)); });
    }
})(jQuery);
