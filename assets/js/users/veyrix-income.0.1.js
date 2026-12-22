/*
 * Veyrix "One Stroke" and "Withdraw" pages. Settings come from window.veyrixIncome.
 * Chain mode: One Stroke is paid from the member's wallet (approve + buyOneStroke)
 * and there is nothing to withdraw. Demo mode: everything is server side.
 */
(function ($) {
    "use strict";

    var C = window.veyrixIncome || {};
    var busy = false;

    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }
    function money(n) { return Number(n || 0).toLocaleString("en-US", { minimumFractionDigits: 2, maximumFractionDigits: 2 }); }
    function reloadSoon() { setTimeout(function () { window.location.reload(); }, 2000); }

    function errorText(err) {
        if (err && err.code === -32002) { return "Your wallet already has an open request. Please open it and finish that first."; }
        if (window.VeyrixChain) { return VeyrixChain.errorText(err); }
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

    /** Runs one action at a time. fn returns true when the page will reload: the button then stays off. */
    async function withButton($btn, fn) {
        if (busy) { return; }
        busy = true;
        var html = $btn.html(), leaving = false;
        var label = function (text) { $btn.html('<span class="spinner-border spinner-border-sm me-1"></span>').append(document.createTextNode(text)); };
        $btn.prop("disabled", true);
        label("Please wait…");
        try {
            leaving = (await fn(label)) === true;
        } catch (err) {
            erroralert(errorText(err));
        } finally {
            $btn.html(html);
            if (!leaving) { busy = false; $btn.prop("disabled", false); }
        }
    }

    // ---------------------------------------------------------------- One Stroke

    $("[data-vx-faucet]").on("click", function () {
        var amount = Math.ceil(Number($(this).data("vx-faucet")));
        withButton($(this), async function (label) {
            if (C.chain) {
                label("Confirm in your wallet…");
                await VeyrixChain.faucet(await VeyrixChain.connect(C.memberWallet), amount);
            } else {
                var res = await post(C.faucetUrl, { amount: amount });
                if (!res.success) { throw new Error(res.error); }
            }
            successalert(money(amount) + " USDT added to your wallet.");
            reloadSoon();
            return true;
        });
    });

    var STEPS = { register: "Join the contract in your wallet…", approve: "Approve USDT in your wallet…", buy: "Confirm the payment in your wallet…" };

    $("#vxOneStrokeBtn").on("click", function () {
        var total = Number($(this).data("total"));
        if (busy || !window.confirm("Activate Slots 1–7 together for " + money(total) + " USDT?")) { return; }
        withButton($(this), async function (label) {
            var res;
            if (C.chain) {
                var from = await VeyrixChain.connect(C.memberWallet);
                await VeyrixChain.buyOneStroke(from, function (step) { label(STEPS[step] || "Please wait…"); });
                label("Paid. Updating your panel…");
                for (var i = 0; i < 15; i++) { // the server reads the chain a few blocks behind
                    res = await post(C.oneStrokeUrl, {});
                    if (res.success) { break; }
                    await sleep(3000);
                }
            } else {
                res = await post(C.oneStrokeUrl, {});
            }
            if (!res.success) { throw new Error(res.error); }
            successalert(res.message);
            reloadSoon();
            return true;
        });
    });

    // ---------------------------------------------------------------- Withdraw

    var $amount = $("#vxWdAmount");
    if ($amount.length) {
        var refresh = function () {
            var a = Number($amount.val()) || 0;
            var fee = a * Number(C.feePercent || 0) / 100;
            $('[data-vx-wd="amount"]').text(money(a));
            $('[data-vx-wd="fee"]').text(money(fee));
            $('[data-vx-wd="net"]').text(money(a - fee));
            $("#vxWdBtn").prop("disabled", busy || !(a > 0 && a >= Number(C.minAmount) && a <= Number(C.balance)));
        };
        $amount.on("input change", refresh);
        $("#vxWdMax").on("click", function () {
            $amount.val(Math.floor(Number(C.balance) * 100) / 100); // never more than the balance
            refresh();
        });
        $("#vxWdBtn").on("click", function () {
            var a = Number($amount.val());
            withButton($(this), async function () {
                var res = await post(C.withdrawUrl, { amount: a });
                if (!res.success) { throw new Error(res.error); }
                successalert(res.message);
                reloadSoon();
                return true;
            });
        });
        refresh();
    }
})(jQuery);
