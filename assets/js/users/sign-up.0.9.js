/*
 * Veyrix sign-up (free: only network gas in chain mode).
 * Chain mode (window.veyrixChain.enabled): the member's wallet calls
 * register(sponsor) on the VeyrixCore contract, then submit-sign-up makes the
 * server read that event and create the account.
 * Other modes: submit-sign-up creates the account directly.
 */
(function ($) {
    "use strict";

    var busy = false;
    var sponsor = { id: "", wallet: "" }; // last sponsor the server accepted

    function chainMode() { return !!(window.veyrixChain && window.veyrixChain.enabled && window.VeyrixChain); }
    function sleep(ms) { return new Promise(function (r) { setTimeout(r, ms); }); }

    function setAccount(account) {
        $("#userwallet").val(account || "");
        is_connected = !!account;
        $(".btn-connect").toggle(!account);
        $(".btn-submit").toggle(!!account);
    }

    function errorText(err) {
        if (err && err.code === -32002) { return "Your wallet already has an open request. Please open it and finish that first."; }
        if (window.VeyrixChain) { return VeyrixChain.errorText(err); }
        if (err && err.code === 4001) { return "You rejected the request in your wallet."; }
        return String((err && err.message) || err || "Something went wrong. Please try again.").slice(0, 200);
    }

    function post(path, data) {
        return new Promise(function (resolve, reject) {
            $.ajax({
                type: "POST",
                url: BASEPATH + path,
                data: $.extend({ _token: token }, data),
                dataType: "json",
                success: resolve,
                error: function (xhr) {
                    reject(new Error(xhr.status === 419
                        ? "This page has expired. Please reload it and try again."
                        : "Could not reach the server. Please try again."));
                }
            });
        });
    }

    /** Ask the server who this sponsor is. Throws when the sponsor cannot be used. */
    async function checkSponsor() {
        var id = String($("#sponsor_id").val() || "").trim();
        sponsor = { id: "", wallet: "" };
        $("#sponsor_name").text("");
        if (id === "") { throw new Error("Please enter a sponsor ID."); }
        var res = await post("/check-sponsor-id", { sponsor_id: id });
        if (!res.success) { throw new Error(res.error); }
        sponsor = { id: id, wallet: String(res.wallet || "").toLowerCase() };
        $("#sponsor_name").text(res.name || "");
    }

    async function connect() {
        if (!window.ethereum) {
            erroralert("No wallet found. Please install MetaMask, or open this page in your wallet app's browser.");
            return;
        }
        if (chainMode()) {
            setAccount(await VeyrixChain.connect(null, true)); // account list + correct network
            return;
        }
        accounts = await window.ethereum.request({ method: "eth_requestAccounts" });
        if (!accounts || !accounts[0]) { throw new Error("No wallet account selected."); }
        setAccount(String(accounts[0]).toLowerCase());
    }

    function submitAccount(account) {
        return post("/submit-sign-up", {
            userwallet: account,
            sponsor_id: sponsor.id,
            leg: $("#leg").val() || "L",
            registration_hash: "",
            isapi: 0
        });
    }

    async function register() {
        var account = String($("#userwallet").val() || "").trim().toLowerCase();
        if (!is_connected || !/^0x[0-9a-f]{40}$/.test(account)) { throw new Error("Please connect your wallet first."); }
        if (!$("#terms").is(":checked")) { throw new Error("Please accept the Terms & Conditions."); }

        blockui();
        try {
            await checkSponsor();
            var res;
            if (chainMode()) {
                // the form's wallet must be the one that signs
                await VeyrixChain.connect(account);
                var already = (await VeyrixChain.member(account)).id !== 0;
                if (!already) { await VeyrixChain.register(account, sponsor.wallet); }

                // The server reads the chain a few blocks behind: give it time.
                for (var i = 0; i < 15; i++) {
                    res = await submitAccount(account);
                    if (res.success || !/not on the chain yet/i.test(String(res.error))) { break; }
                    await sleep(3000);
                }
                if (!res.success) { throw new Error(res.error); }
                if (already) {
                    successalert("This wallet is already registered. Please sign in.");
                    setTimeout(function () { window.location.href = BASEPATH + "/sign-in"; }, 2500);
                    return;
                }
            } else {
                res = await submitAccount(account);
                if (!res.success) { throw new Error(res.error); }
            }

            $("#auth-main").hide();
            $(".message").addClass("comein");
            $(".check").addClass("scaledown");
            setTimeout(function () { window.location.href = BASEPATH + "/sign-in"; }, 4000);
        } finally {
            unblockui();
        }
    }

    function guarded(fn) {
        return async function (e) {
            e.preventDefault();
            if (busy) { return; }
            busy = true;
            try { await fn(); } catch (err) { erroralert(errorText(err)); } finally { busy = false; }
        };
    }

    // Bound at once (not on ready): the page fires change() for a referral link right after this file.
    $("#sponsor_id").on("change", function () {
        if (String($(this).val() || "").trim() === "") { $("#sponsor_name").text(""); return; }
        checkSponsor().catch(function (err) { erroralert(errorText(err)); });
    });
    $("#userwallet").prop("readonly", true);
    $(".btn-connect").on("click", guarded(connect));
    $(".btn-submit").on("click", guarded(register));
    $("#ok").on("click", function () { window.location.href = BASEPATH + "/sign-in"; });

    // Another account chosen in the wallet: show that one, never the old one.
    if (window.ethereum && window.ethereum.on) {
        window.ethereum.on("accountsChanged", function (list) {
            if (!is_connected || busy) { return; }
            setAccount(list && list[0] ? String(list[0]).toLowerCase() : "");
        });
    }
})(jQuery);
