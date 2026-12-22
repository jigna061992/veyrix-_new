let rid = 0;

/**
 * Guards processstake() against running twice concurrently for the same
 * click — e.g. this script's own click handler firing more than once for
 * one physical click (double-bound listener, a second <script> include,
 * etc.). Each run of processstake() reserves/burns a tree position via
 * previewPurchaseType() BEFORE any payment exists; if a second run starts
 * before the first one's cleanup (releasePreviewReservation() on
 * cancel/reject/failure) has finished, two reservations get created but
 * releaseFailedReservation() can only safely roll back the newest one —
 * the other stays permanently burned (by design, see its own comments),
 * shifting the buyer's position count and which sponsor a later retry
 * resolves to. Real incident: two "Opps! User denied transaction
 * signature" errors from one click, then a retry landing on the company
 * wallet instead of the buyer's real sponsor.
 */
let purchaseInFlight = false;

/**
 * Guards every on-chain purchase against paying from a MetaMask account
 * that doesn't match the wallet registered to this login. Must be called
 * right after connectwallet() resolves `accounts`, and BEFORE any
 * balanceOf/approve/invest call — otherwise USDT can be spent from the
 * wrong wallet before the mismatch is ever detected (it used to only be
 * caught server-side, after the money had already left the wallet).
 *
 * Fails CLOSED: if the connected wallet or the registered wallet can't be
 * determined at all, that's treated as a block, not a pass-through — a real
 * incident showed window.memberWalletAddress can end up empty (stale
 * session/page load), which used to silently skip this whole check and let
 * a genuinely mismatched payment reach the chain, only to be rejected by
 * the server-side check afterward with the money already gone.
 */
function walletMismatchBlocked() {
  if (!accounts || !accounts[0]) {
    erroralert(
      "Could not detect your connected wallet. Please reconnect MetaMask and try again — no payment was made.",
    );
    unblockui();
    return true;
  }
  if (!window.memberWalletAddress) {
    erroralert(
      "Could not verify your registered wallet for this login (your page may be out of date). Please reload the page and try again — no payment was made.",
    );
    unblockui();
    return true;
  }
  if (accounts[0].toLowerCase() !== window.memberWalletAddress.toLowerCase()) {
    erroralert(
      "Connected wallet (" +
        obscureAddress(accounts[0]) +
        ") does not match your registered wallet for this login. Switch MetaMask to your registered wallet and try again — no payment was made.",
    );
    unblockui();
    return true;
  }
  return false;
}

let coin_rate = PHP2JS.data.coin_rate;
let contract_addr = PHP2JS.data.usdt_con_addr;
let contract_abi = JSON.parse(PHP2JS.data.usdt_con_abi);

let payable_coin = 0;

const deposit_addr = PHP2JS.data.to_address;

// FinexVault (BSC) — instant on-chain buy, no admin approval.
const blockchainEnabled = !!PHP2JS.data.blockchain_enabled;
const finexVaultAddress = PHP2JS.data.finex_vault_address || "";
let finexVaultAbi = [];
try {
  finexVaultAbi =
    typeof PHP2JS.data.finex_vault_abi === "string"
      ? JSON.parse(PHP2JS.data.finex_vault_abi || "[]")
      : PHP2JS.data.finex_vault_abi || [];
} catch (e) {
  finexVaultAbi = [];
}
const bscChainId = parseInt(PHP2JS.data.bsc_chain_id || 97, 10);

// Personal Vault system — used only for members with zero prior activations
// (Laravel decides this server-side). A direct's payment goes straight into
// their sponsor's own vault instead of the shared FinexVault above.
const usePersonalVault = !!PHP2JS.data.use_personal_vault;
const personalVaultFactoryAddress = PHP2JS.data.personal_vault_factory_address || "";
const sponsorVaultAddress = PHP2JS.data.sponsor_vault_address || "";
const sponsorWalletAddress = PHP2JS.data.sponsor_wallet_address || "";
let personalVaultFactoryAbi = [];
try {
  personalVaultFactoryAbi =
    typeof PHP2JS.data.personal_vault_factory_abi === "string"
      ? JSON.parse(PHP2JS.data.personal_vault_factory_abi || "[]")
      : PHP2JS.data.personal_vault_factory_abi || [];
} catch (e) {
  personalVaultFactoryAbi = [];
}

jQuery(document).ready(function () {
  // Card "Activate" selects that fixed slot and starts the existing USDT payment flow.
  jQuery(".btn-activate-slot").on("click", function (e) {
    e.preventDefault();

    var stakeId = $(this).data("stakeid");
    var amount = $(this).data("amount");
    var slotNumber = $(this).data("slot");

    if (!stakeId) {
      erroralert(
        "This slot package is not configured yet. Please contact support.",
      );
      return false;
    }

    selectSlot(stakeId, amount, slotNumber);
    processstake();
  });
});

// Select a fixed slot package (no manual amount entry).
function selectSlot(stakeId, amount, slotNumber) {
  $("#topup_amount").val(amount);

  $("input[name=package]").prop("checked", false);
  $("input[name=package][stakeid='" + stakeId + "']").prop("checked", true);

  if (!$("input[name=paymentmode]").is(":checked")) {
    $("#payment_alc").prop("checked", true);
  }

  $("#txt_amount").text("$" + Number(amount).toLocaleString());
  if (slotNumber) {
    $("#txt_next_slot").text("Slot " + slotNumber);
  }

  getcalculation();
}

function getcalculation() {
  var amount = parseFloat($("#topup_amount").val());

  if (isNaN(amount)) {
    amount = 0;
  }

  var cap = parseFloat($("input[name=package]:checked").attr("cap"));
  if (isNaN(cap)) {
    cap = 0;
  }

  $("#txt_cap").text((cap > 0 ? cap.toFixed(2) : "0") + "x");

  var apy = parseFloat(window.directRoiPercent);
  if (isNaN(apy)) {
    apy = parseFloat(window.slotMeta && window.slotMeta.direct_roi_percent);
  }
  if (isNaN(apy)) {
    apy = 0;
  }

  var payable = (amount / coin_rate).toFixed(8);
  payable_coin = payable;

  $("#txt_apy").text(apy.toFixed(0) + "%");
  $("#txt_payable").text(payable);

  if (amount > 0) {
    $("#txt_amount").text("$" + Number(amount).toLocaleString());
  }

  $("#amount_error").hide().text("");
}

jQuery(".btn-submit").bind("click", function (e) {
  e.preventDefault();
  processstake();
});

async function processstake() {
  // See purchaseInFlight's own comment — refuses to start a second reserve
  // + on-chain attempt while one is still in flight, instead of silently
  // burning a tree position on a duplicate run.
  if (purchaseInFlight) {
    return false;
  }

  if (!$("input[name='package']").is(":checked")) {
    erroralert("Please activate your next eligible slot");
    return false;
  }

  var selectedState = $("input[name='package']:checked").attr("data-state");
  if (selectedState && selectedState !== "ready") {
    erroralert("Only the next eligible slot can be activated");
    return false;
  }

  if (!$("input[name='paymentmode']").is(":checked")) {
    erroralert("Please select payment option");
    return false;
  }

  const decimal = $("input[name='paymentmode']:checked").attr("decimal");
  const payment = $("input[name='paymentmode']:checked").attr("value");

  const amount = $("#topup_amount").val();
  const slotAmount = $("input[name='package']:checked").attr("stakeamount");

  if (amount == "" || amount <= 0) {
    erroralert("Please select a slot to activate");
    return false;
  }

  // Amount must exactly match the selected fixed slot — no custom values.
  if (parseFloat(amount) !== parseFloat(slotAmount)) {
    erroralert("Investment amount must match the selected slot");
    return false;
  }

  // Refresh payable from the fixed slot amount before sending chain tx.
  getcalculation();

  purchaseInFlight = true;
  try {
        if (usePersonalVault) {
      if (!personalVaultFactoryAddress || !personalVaultFactoryAbi.length) {
        erroralert(
          "Personal vault system is not configured. Set FINEX_VAULT_FACTORY_ADDRESS in .env and reload.",
        );
        return false;
      }
      if (!sponsorVaultAddress) {
        erroralert(
          "Could not resolve your sponsor's vault address. Contact support.",
        );
        return false;
      }
      blockui();

      const preview = await fetchPurchasePreview();

      // Server is still finishing a previous Activate/cancel for this exact
      // slot (rapid double-click, cancel+immediate-retry, refresh mid-request).
      // Must be caught HERE, before the "else" below — otherwise it silently
      // falls into investViaPersonalVault() and starts a real on-chain
      // payment through the wrong flow instead of just asking the buyer to
      // wait a moment.
      if (preview && preview.type === "busy") {
        erroralert(
          preview.error ||
            "Please wait a few seconds and try again — your previous request for this slot is still being processed.",
        );
        unblockui();
        return;
      }

      if (
        preview &&
        preview.type === "plain" &&
        preview.wallet_address &&
        web3.utils.isAddress(preview.wallet_address)
      ) {
        await investDirectToSponsorWallet(amount, preview.wallet_address);
      } else {
        await investViaPersonalVault(amount);
      }
      return;
    }


    // Instant on-chain buy only — no pending / admin approval path.
    if (!blockchainEnabled || !finexVaultAddress || !finexVaultAbi.length) {
      erroralert(
        "Smart contract vault is not configured. Set FINEX_VAULT_ADDRESS in .env and reload.",
      );
      return false;
    }

    blockui();

    // If Laravel already has earlier slots (legacy admin path), sync vault first
    // so invest(nextSlot) does not revert with FinexVault: sequence.
    const synced = await syncChainSlotsBeforeInvest();
    if (!synced) {
      return;
    }

    await investViaFinexVault(payment, decimal, amount);
  } finally {
    purchaseInFlight = false;
  }
}

function syncChainSlotsBeforeInvest() {
  return new Promise(function (resolve) {
    $.ajax({
      type: "POST",
      url: BASEPATH + "/sync-chain-slots",
      data: { _token: token },
      dataType: "json",
      success: function (result) {
        if (result && result.success) {
          resolve(true);
          return;
        }
        erroralert(
          (result && result.error) ||
            "Could not sync on-chain slots before payment.",
        );
        unblockui();
        resolve(false);
      },
      error: function () {
        erroralert("Network error while syncing on-chain slots.");
        unblockui();
        resolve(false);
      },
    });
  });
}

async function ensureBscNetwork() {
  if (!window.ethereum) {
    throw new Error("MetaMask (or a Web3 wallet) is required.");
  }

  const hexId = "0x" + Number(bscChainId).toString(16);
  try {
    await window.ethereum.request({
      method: "wallet_switchEthereumChain",
      params: [{ chainId: hexId }],
    });
  } catch (switchError) {
    // 4902 = chain not added
    if (
      switchError &&
      (switchError.code === 4902 || switchError.code === -32603)
    ) {
      await window.ethereum.request({
        method: "wallet_addEthereumChain",
        params: [
          {
            chainId: hexId,
            chainName: bscChainId === 97 ? "BSC Testnet" : "BNB Smart Chain",
            nativeCurrency: { name: "BNB", symbol: "BNB", decimals: 18 },
            rpcUrls: [
              bscChainId === 97
                ? "https://data-seed-prebsc-1-s1.binance.org:8545"
                : "https://bsc-dataseed1.binance.org/",
            ],
            blockExplorerUrls: [
              bscChainId === 97
                ? "https://testnet.bscscan.com"
                : "https://bscscan.com",
            ],
          },
        ],
      });
    } else {
      throw switchError;
    }
  }
}

/**
 * Purchase a slot via the Personal Vault Factory — USDT goes straight into
 * the sponsor's own vault, not the shared FinexVault. No pre-reserve step:
 * the Factory doesn't enforce on-chain sequencing (Laravel already validates
 * "next slot" server-side), so the frontend just sends the final tx hash once.
 */
async function investViaPersonalVault(amount) {
  try {
    await ensureBscNetwork();
    await connectwallet();
    if (walletMismatchBlocked()) return;

    const slotNumber = parseInt(
      $("input[name=package]:checked").attr("slotnumber") ||
        $("input[name=package]:checked").attr("data-slot") ||
        (window.slotMeta && window.slotMeta.next_slot) ||
        "1",
      10,
    );
    const stakeId = $("input[name=package]:checked").attr("stakeid");

    const amountwei = web3.utils.toWei(amount.toString(), "ether");

    if (!contract_addr || !web3.utils.isAddress(contract_addr)) {
      erroralert(
        "USDT contract address missing. Set BLOCKCHAIN_USDT_ADDRESS in .env.",
      );
      unblockui();
      return;
    }
    if (
      !personalVaultFactoryAddress ||
      !web3.utils.isAddress(personalVaultFactoryAddress)
    ) {
      erroralert("Vault factory address missing.");
      unblockui();
      return;
    }
    if (!web3.utils.isAddress(sponsorVaultAddress)) {
      erroralert("Sponsor vault address is invalid.");
      unblockui();
      return;
    }

    const erc20Abi = [
      {
        inputs: [{ name: "account", type: "address" }],
        name: "balanceOf",
        outputs: [{ name: "", type: "uint256" }],
        stateMutability: "view",
        type: "function",
      },
      {
        inputs: [
          { name: "owner", type: "address" },
          { name: "spender", type: "address" },
        ],
        name: "allowance",
        outputs: [{ name: "", type: "uint256" }],
        stateMutability: "view",
        type: "function",
      },
      {
        inputs: [
          { name: "spender", type: "address" },
          { name: "amount", type: "uint256" },
        ],
        name: "approve",
        outputs: [{ name: "", type: "bool" }],
        stateMutability: "nonpayable",
        type: "function",
      },
    ];
    const usdt = new web3.eth.Contract(erc20Abi, contract_addr);
    const factory = new web3.eth.Contract(
      personalVaultFactoryAbi,
      personalVaultFactoryAddress,
    );

    let balance;
    try {
      balance = await usdt.methods.balanceOf(accounts[0]).call();
    } catch (balErr) {
      erroralert(
        "Could not read your USDT balance. Make sure MetaMask is on BNB Smart Chain (Mainnet) and try again.",
      );
      unblockui();
      return;
    }
    if (BigInt(balance) < BigInt(amountwei)) {
      erroralert(
        "Not enough USDT in your wallet for this slot. Add USDT (BEP-20) to your wallet and retry.",
      );
      unblockui();
      return;
    }

    // Approve the SPONSOR's vault directly — not the factory — since the
    // vault itself pulls the funds via receiveBusiness(). Its address is
    // predictable (CREATE2) and already correct even if not deployed yet.
    let allowance = await usdt.methods
      .allowance(accounts[0], sponsorVaultAddress)
      .call();
    if (BigInt(allowance) < BigInt(amountwei)) {
      const approveTx = usdt.methods.approve(sponsorVaultAddress, amountwei);
      let gasprice = await web3.eth.getGasPrice();
      gasprice = Math.round(gasprice * 1.2);
      let gas_estimate = await approveTx.estimateGas({ from: accounts[0] });
      gas_estimate = Math.round(gas_estimate * 1.2);
      await approveTx.send({
        from: accounts[0],
        gas: web3.utils.toHex(gas_estimate),
        gasPrice: web3.utils.toHex(gasprice),
      });

      // web3.js resolving .send() only means the approve tx got a receipt —
      // BSC testnet's public RPC endpoints load-balance across nodes that
      // don't all catch up at the same instant, so the very next call
      // (invest()'s internal transferFrom) can still hit a node reporting
      // the OLD allowance and revert with ERC20InsufficientAllowance even
      // though the approval genuinely succeeded. Re-read allowance from a
      // fresh call and give it a few retries before moving on.
      for (let attempt = 0; attempt < 5; attempt++) {
        allowance = await usdt.methods
          .allowance(accounts[0], sponsorVaultAddress)
          .call();
        if (BigInt(allowance) >= BigInt(amountwei)) {
          break;
        }
        await new Promise((resolve) => setTimeout(resolve, 1500));
      }
      if (BigInt(allowance) < BigInt(amountwei)) {
        erroralert(
          "Approval confirmed but not yet visible on-chain. Please wait a few seconds and click Activate again.",
        );
        unblockui();
        return;
      }
    }

    let sponsor =
      window.sponsorWalletAddress ||
      PHP2JS.data.sponsor_wallet ||
      "0x0000000000000000000000000000000000000000";
    if (!sponsor || sponsor === "") {
      sponsor = "0x0000000000000000000000000000000000000000";
    }

    const investTx = factory.methods.invest(slotNumber, sponsor, 0);
    let gasprice2 = await web3.eth.getGasPrice();
    gasprice2 = Math.round(gasprice2 * 1.2);
    let gas2 = await investTx.estimateGas({ from: accounts[0] });
    gas2 = Math.round(gas2 * 1.2);

    await investTx
      .send({
        from: accounts[0],
        gas: web3.utils.toHex(gas2),
        gasPrice: web3.utils.toHex(gasprice2),
      })
      .on("receipt", (receipt) => {
        if (receipt.status) {
          submitPersonalVaultHash(receipt.transactionHash, stakeId, amount);
        } else {
          erroralert("On-chain investment failed.");
          unblockui();
        }
      })
      .on("error", (error) => {
        erroralert(error.message || "Vault investment failed.");
        unblockui();
      });
  } catch (err) {
    console.log(err);
    erroralert(err.message || "An unexpected error occurred.");
    unblockui();
  }
}

/**
 * Slot-activation success popup (buy-bot.blade.php #slotSuccessModal) —
 * shows the member's name, System ID and the slot amount that was paid,
 * instead of the plain success toast. Falls back to successalert + redirect
 * if the modal markup isn't on the page for some reason.
 */
function showSlotSuccess(amount, slotNumber) {
  var $m = $("#slotSuccessModal");
  var amt = parseFloat(amount || 0) || 0;

  if (!$m.length) {
    successalert("Slot activated successfully!");
    window.location.href = BASEPATH + "/dashboard";
    return;
  }

  var info = window.memberInfo || {};
  $("#ssName").text(info.name || "Member");
  $("#ssUserId").text(info.system_id || "—");
  $("#ssAmountLabel").text(slotNumber ? "Slot " + slotNumber + " Amount" : "Slot Amount");
  $("#ssAmount").text("$" + amt.toFixed(2));
  $m.css("display", "flex");
}

$(document).on("click", "#ssDone", function () {
  window.location.href = BASEPATH + "/dashboard";
});

/**
 * Shared by submitPersonalVaultHash() and submitDirectWalletHash() — both
 * ask Laravel to verify an on-chain tx that already happened (MetaMask
 * already confirmed it) and credit it. The backend's own verify*() call
 * already retries for several seconds against RPC log-indexing lag, but on
 * a busy testnet that isn't always enough. A failure here does NOT mean the
 * payment failed — it usually means it just hasn't been *seen* yet.
 *
 * Real incident this fixes: a buyer's transfer landed correctly on-chain,
 * this check failed once on a transient lag, the old error message told
 * them to click "Activate" again — which starts a brand NEW on-chain
 * payment, not a re-check of this same hash — and they ended up paying
 * twice while the first payment sat stranded, unreconciled. Auto-retrying
 * the SAME hash here (instead of ever suggesting a new payment) is what
 * actually closes that gap.
 *
 * Only retries reason codes that mean "might just be a lag" (missing/no
 * reason_code, or explicitly not_found/log_lag). 'reverted' and
 * 'amount_mismatch' are permanent outcomes — retrying the same hash can
 * never fix those, so it fails fast instead of stalling the buyer.
 */
function verifyOnChainSubmission(url, hash, stakeId, amount, attemptsLeft) {
  if (typeof attemptsLeft !== "number") {
    attemptsLeft = 5;
  }

  $.ajax({
    type: "POST",
    url: url,
    data: { _token: token, hash: hash, stake_id: stakeId, amount: amount },
    dataType: "json",
    success: function (result) {
      if (result && result.success && result.activated) {
        unblockui();
        showSlotSuccess(amount, $("input[name=package]:checked").attr("slotnumber"));
        return;
      }

      var reasonCode = result && result.reason_code;
      var permanent = reasonCode === "reverted" || reasonCode === "amount_mismatch";

      if (!permanent && attemptsLeft > 0) {
        setTimeout(function () {
          verifyOnChainSubmission(url, hash, stakeId, amount, attemptsLeft - 1);
        }, 4000);
        return;
      }

      unblockui();
      erroralert(
        (result && result.error) ||
          "Payment confirmed but activation failed. Contact support with your tx hash.",
      );
    },
    error: function () {
      if (attemptsLeft > 0) {
        setTimeout(function () {
          verifyOnChainSubmission(url, hash, stakeId, amount, attemptsLeft - 1);
        }, 4000);
        return;
      }
      unblockui();
      erroralert(
        "Network error while confirming activation. If your payment already went through, do not send it again — reload this page in a minute to check, or contact support with tx " +
          hash,
      );
    },
  });
}

function submitPersonalVaultHash(hash, stakeId, amount) {
  verifyOnChainSubmission(
    BASEPATH + "/process-submit-personal-vault-buy",
    hash,
    stakeId,
    amount,
  );
}

/**
 * Called right when "Activate" is clicked, as close to the on-chain
 * transaction as practical — asks Laravel whether this specific next-slot
 * purchase would currently land on a plain-credit (Sponsor Income) position.
 * If so, the payment can skip the vault entirely and go straight,
 * wallet-to-wallet, to the sponsor — fee-free. Any other answer (including a
 * network error) falls back to the existing, unchanged vault flow.
 */
function fetchPurchasePreview() {
  return new Promise(function (resolve) {
    $.ajax({
      type: "POST",
      url: BASEPATH + "/preview-purchase-type",
      data: { _token: token },
      dataType: "json",
      success: function (result) {
        resolve(result || { type: "unavailable" });
      },
      error: function () {
        resolve({ type: "unavailable" });
      },
    });
  });
}

/**
 * previewPurchaseType() reserves (burns) a tree position the instant it's
 * called, before any on-chain transaction exists. If the buyer's payment
 * attempt then definitely fails to happen — they reject/cancel in their
 * wallet, have insufficient balance, gas estimation fails, or the mined
 * transaction comes back status=false — that reservation must be released
 * here or it stays permanently burned even though no payment was ever made.
 * Safe to call even when there's nothing to release.
 */
function releasePreviewReservation() {
  return new Promise(function (resolve) {
    $.ajax({
      type: "POST",
      url: BASEPATH + "/cancel-purchase-reservation",
      data: { _token: token },
      dataType: "json",
      complete: function () {
        resolve();
      },
    });
  });
}

/**
 * Fee-free counterpart to investViaPersonalVault() — no Factory, no vault,
 * just a plain ERC20 transfer straight to the sponsor's own wallet. Only
 * called when fetchPurchasePreview() confirms this exact purchase is a
 * plain-credit (Sponsor Income) position; Earmark/Retopup positions always
 * go through investViaPersonalVault() unchanged.
 */
async function investDirectToSponsorWallet(amount, sponsorWallet) {
  try {
    await ensureBscNetwork();
    await connectwallet();
    if (walletMismatchBlocked()) {
      await releasePreviewReservation();
      return;
    }

    const stakeId = $("input[name=package]:checked").attr("stakeid");
    const amountwei = web3.utils.toWei(amount.toString(), "ether");

    if (!contract_addr || !web3.utils.isAddress(contract_addr)) {
      erroralert(
        "USDT contract address missing. Set BLOCKCHAIN_USDT_ADDRESS in .env.",
      );
      await releasePreviewReservation();
      unblockui();
      return;
    }
    if (!web3.utils.isAddress(sponsorWallet)) {
      erroralert("Sponsor wallet address is invalid.");
      await releasePreviewReservation();
      unblockui();
      return;
    }

    const erc20Abi = [
      {
        inputs: [{ name: "account", type: "address" }],
        name: "balanceOf",
        outputs: [{ name: "", type: "uint256" }],
        stateMutability: "view",
        type: "function",
      },
      {
        inputs: [
          { name: "recipient", type: "address" },
          { name: "amount", type: "uint256" },
        ],
        name: "transfer",
        outputs: [{ name: "", type: "bool" }],
        stateMutability: "nonpayable",
        type: "function",
      },
    ];
    const usdt = new web3.eth.Contract(erc20Abi, contract_addr);

    let balance;
    try {
      balance = await usdt.methods.balanceOf(accounts[0]).call();
    } catch (balErr) {
      erroralert(
        "Could not read your USDT balance. Make sure MetaMask is on BNB Smart Chain (Mainnet) and try again.",
      );
      await releasePreviewReservation();
      unblockui();
      return;
    }
    if (BigInt(balance) < BigInt(amountwei)) {
      erroralert(
        "Not enough USDT in your wallet for this slot. Add USDT (BEP-20) to your wallet and retry.",
      );
      await releasePreviewReservation();
      unblockui();
      return;
    }

    const transferTx = usdt.methods.transfer(sponsorWallet, amountwei);
    let gasprice = await web3.eth.getGasPrice();
    gasprice = Math.round(gasprice * 1.2);
    let gas = await transferTx.estimateGas({ from: accounts[0] });
    gas = Math.round(gas * 1.2);

    await transferTx
      .send({
        from: accounts[0],
        gas: web3.utils.toHex(gas),
        gasPrice: web3.utils.toHex(gasprice),
      })
      .on("receipt", async (receipt) => {
        if (receipt.status) {
          submitDirectWalletHash(receipt.transactionHash, stakeId, amount);
        } else {
          erroralert("On-chain payment failed.");
          await releasePreviewReservation();
          unblockui();
        }
      })
      .on("error", async (error) => {
        erroralert(error.message || "Direct wallet payment failed.");
        await releasePreviewReservation();
        unblockui();
      });
  } catch (err) {
    console.log(err);
    erroralert(err.message || "An unexpected error occurred.");
    await releasePreviewReservation();
    unblockui();
  }
}

function submitDirectWalletHash(hash, stakeId, amount) {
  verifyOnChainSubmission(
    BASEPATH + "/process-submit-direct-wallet-txn",
    hash,
    stakeId,
    amount,
  );
}

async function investViaFinexVault(payment, decimal, amount) {
  try {
    await ensureBscNetwork();
    await connectwallet();
    if (walletMismatchBlocked()) return;

    const slotNumber = parseInt(
      $("input[name=package]:checked").attr("slotnumber") ||
        $("input[name=package]:checked").attr("data-slot") ||
        (window.slotMeta && window.slotMeta.next_slot) ||
        "1",
      10,
    );

    var amountwei;
    if (decimal == 18) {
      amountwei = web3.utils.toWei(payable_coin.toString(), "ether");
    } else if (decimal == 6) {
      amountwei = web3.utils.toWei(amount.toString(), "mwei");
    } else {
      amountwei = web3.utils.toWei(payable_coin.toString(), "ether");
    }

    if (!contract_addr || !web3.utils.isAddress(contract_addr)) {
      erroralert(
        "USDT contract address missing. Please contact support.",
      );
      unblockui();
      return;
    }
    if (!finexVaultAddress || !web3.utils.isAddress(finexVaultAddress)) {
      erroralert("Vault address missing. Set FINEX_VAULT_ADDRESS in .env.");
      unblockui();
      return;
    }

    // Prefer minimal ERC20 ABI for balance/allowance/approve (avoids ABI mismatch toast)
    const erc20Abi = [
      {
        inputs: [{ name: "account", type: "address" }],
        name: "balanceOf",
        outputs: [{ name: "", type: "uint256" }],
        stateMutability: "view",
        type: "function",
      },
      {
        inputs: [
          { name: "owner", type: "address" },
          { name: "spender", type: "address" },
        ],
        name: "allowance",
        outputs: [{ name: "", type: "uint256" }],
        stateMutability: "view",
        type: "function",
      },
      {
        inputs: [
          { name: "spender", type: "address" },
          { name: "amount", type: "uint256" },
        ],
        name: "approve",
        outputs: [{ name: "", type: "bool" }],
        stateMutability: "nonpayable",
        type: "function",
      },
    ];
    const usdt = new web3.eth.Contract(erc20Abi, contract_addr);
    const vault = new web3.eth.Contract(finexVaultAbi, finexVaultAddress);

    let balance;
    try {
      balance = await usdt.methods.balanceOf(accounts[0]).call();
    } catch (balErr) {
      erroralert(
        "Could not read your USDT balance. Make sure MetaMask is on BNB Smart Chain (Mainnet) and try again.",
      );
      unblockui();
      return;
    }
    if (BigInt(balance) < BigInt(amountwei)) {
      erroralert(
        "Not enough USDT in your wallet for this slot. Add USDT (BEP-20) to your wallet and retry.",
      );
      unblockui();
      return;
    }

    // Ensure allowance for vault
    let allowance = await usdt.methods
      .allowance(accounts[0], finexVaultAddress)
      .call();
    if (BigInt(allowance) < BigInt(amountwei)) {
      const approveTx = usdt.methods.approve(finexVaultAddress, amountwei);
      let gasprice = await web3.eth.getGasPrice();
      gasprice = Math.round(gasprice * 1.2);
      let gas_estimate = await approveTx.estimateGas({ from: accounts[0] });
      gas_estimate = Math.round(gas_estimate * 1.2);
      await approveTx.send({
        from: accounts[0],
        gas: web3.utils.toHex(gas_estimate),
        gasPrice: web3.utils.toHex(gasprice),
      });
    }

    let sponsor =
      window.sponsorWalletAddress ||
      PHP2JS.data.sponsor_wallet ||
      "0x0000000000000000000000000000000000000000";
    if (!sponsor || sponsor === "") {
      sponsor = "0x0000000000000000000000000000000000000000";
    }

    // Reserve an off-chain order id on the server BEFORE sending the invest tx.
    // If we send the invest with offchainId=0 the contract may revert with
    // `FinexVault: sequence` because the server-side sequence wasn't advanced.
    const preResult = await submitHashRequest(0, payment, 0, "", false);
    if (!preResult || !preResult.success) {
      erroralert(
        (preResult && preResult.error) ||
          "Could not create off-chain order before investment.",
      );
      unblockui();
      return;
    }

    const offchainId = rid || 0;
    const investTx = vault.methods.invest(slotNumber, sponsor, offchainId);

    let gasprice2 = await web3.eth.getGasPrice();
    gasprice2 = Math.round(gasprice2 * 1.2);
    let gas2 = await investTx.estimateGas({ from: accounts[0] });
    gas2 = Math.round(gas2 * 1.2);

    await investTx
      .send({
        from: accounts[0],
        gas: web3.utils.toHex(gas2),
        gasPrice: web3.utils.toHex(gasprice2),
      })
      .on("transactionHash", (hash) => {
        // Record processing hash (status 1) — not pending admin.
        submitHashRequest(rid, payment, 1, hash, false);
      })
      .on("receipt", (receipt) => {
        if (receipt.status) {
          // Instant activation after confirmed vault invest.
          submitHashRequest(rid, payment, 2, receipt.transactionHash, true);
        } else {
          erroralert("On-chain investment failed.");
          unblockui();
        }
      })
      .on("error", (error) => {
        erroralert(error.message || "Vault investment failed.");
        unblockui();
      });
  } catch (err) {
    console.log(err);
    erroralert(err.message || "An unexpected error occurred.");
    unblockui();
  }
}

/**
 * @param {boolean} finalize - when true, show result and redirect after status 2
 */
async function submitHashRequest(id, payment, status, hash, finalize) {
  const stake_id = $("input[name=package]:checked").attr("stakeid");
  const amount = $("#topup_amount").val();

  var reqObj = {
    _token: token,
    id: id,
    stake_id: stake_id,
    payment: payment,
    amount: amount,
    status: status,
    hash: hash,
  };

  return new Promise(function (resolve, reject) {
    $.ajax({
      type: "POST",
      url: BASEPATH + "/process-submit-buy-bot",
      data: reqObj,
      dataType: "json",
      success: function (result) {
        if (result && result.success) {
          if (result.id) {
            rid = result.id;
          }
          if (finalize || status == 2) {
            unblockui();
            if (result.activated) {
              showSlotSuccess(amount, $("input[name=package]:checked").attr("slotnumber"));
            } else {
              erroralert(
                result.error ||
                  result.message ||
                  "Payment confirmed but activation failed. Contact support with your tx hash.",
              );
            }
          }
          resolve(result);
          return;
        }

        // result.success == false
        if (finalize || status == 2) {
          erroralert(result.error || "Activation failed.");
          unblockui();
        } else if (status == 1 && result.id) {
          rid = result.id;
        } else if (status != 1) {
          erroralert(result.error || "Request failed.");
          unblockui();
        }
        resolve(result);
      },
      error: function () {
        if (finalize || status == 2) {
          erroralert("Network error while confirming activation.");
          unblockui();
        }
        reject(new Error("Network error while submitting buy"));
      },
    });
  });
}
