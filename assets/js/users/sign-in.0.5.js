/*
 * Veyrix sign-in with the member's own wallet.
 *   1. Connect Wallet  -> pick an account
 *   2. Login           -> sign the server's one-time message (free, no transaction)
 *   3. submit-sign-in  -> server checks the signature and logs the member in
 * The page does not need a blockchain network for this, only the wallet.
 */
(function ($) {
    "use strict";

    var busy = false;

    function wallet() { return window.ethereum || null; }

    function setAccount(account) {
        $("#userwallet").val(account || "");
        is_connected = !!account;
        $(".btn-connect").toggle(!account);
        $(".btn-submit").toggle(!!account);
    }

    function errorText(err) {
        if (err && err.code === 4001) { return "You rejected the request in your wallet."; }
        if (err && err.code === -32002) { return "Your wallet already has an open request. Please open it and finish that first."; }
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

    function toHex(text) {
        var bytes = new TextEncoder().encode(text), hex = "0x";
        for (var i = 0; i < bytes.length; i++) { hex += bytes[i].toString(16).padStart(2, "0"); }
        return hex;
    }

    async function connect() {
        if (!wallet()) {
            erroralert("No wallet found. Please install MetaMask, or open this page in your wallet app's browser.");
            return;
        }
        // Show the account list, so the person chooses which wallet to use.
        try {
            await wallet().request({ method: "wallet_requestPermissions", params: [{ eth_accounts: {} }] });
        } catch (e) {
            if (e && (e.code === 4001 || e.code === -32002)) { throw e; }
            // wallet without an account list: eth_requestAccounts below is enough
        }
        accounts = await wallet().request({ method: "eth_requestAccounts" });
        if (!accounts || !accounts[0]) { throw new Error("No wallet account selected."); }
        setAccount(String(accounts[0]).toLowerCase());
    }

    async function login() {
        var account = String($("#userwallet").val() || "").trim().toLowerCase();
        if (!wallet() || !/^0x[0-9a-f]{40}$/.test(account)) {
            setAccount("");
            erroralert("Please connect your wallet first.");
            return;
        }
        blockui();
        try {
            var step = await post("/sign-in-message", { wallet: account });
            if (!step.success) { throw new Error(step.error); }
            var signature = await wallet().request({ method: "personal_sign", params: [toHex(step.message), account] });
            var res = await post("/submit-sign-in", { wallet: account, signature: signature });
            if (!res.success) { throw new Error(res.error); }
            window.location.href = BASEPATH + "/dashboard";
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

    $(function () {
        $("#userwallet").prop("readonly", true);
        $(".btn-connect").on("click", guarded(connect));
        $(".btn-submit").on("click", guarded(login));

        // Another account chosen in the wallet: show that one, never the old one.
        if (wallet() && wallet().on) {
            wallet().on("accountsChanged", function (list) {
                if (!is_connected || busy) { return; }
                setAccount(list && list[0] ? String(list[0]).toLowerCase() : "");
            });
        }
    });
})(jQuery);
