jQuery(function ($) {
  // "DETAIL" button — the explanatory paragraph is hidden until clicked,
  // then toggles open/closed on repeat clicks.
  $("#tt-detail-toggle").on("click", function () {
    $("#tt-detail-text").slideToggle(150);
  });

  const $container = $("#tt-slots-container");

  function toggleNode($node) {
    const $child = $node.closest(".tt-child, .tt-root-block");
    const $slot = $child.children(".tt-children-slot").first();

    if ($slot.length === 0) {
      return;
    }

    if ($slot.attr("data-loaded") === "1") {
      $node.toggleClass("expanded");
      $slot.slideToggle(150);
      return;
    }

    const memberId = $node.attr("data-id");
    if (!memberId) {
      return;
    }
    const slotNumber = $node.closest(".tt-wrap").data("slot");

    $node.addClass("expanded");
    const $hintLabel = $node.find(".tt-expand-hint span");
    const originalLabel = $hintLabel.text();
    $hintLabel.text("Loading...");

    $.ajax({
      type: "GET",
      url: BASEPATH + "/team-tree/children/" + memberId,
      data: { slot: slotNumber },
      dataType: "html",
      success: function (html) {
        $slot.html(html).attr("data-loaded", "1").hide().slideDown(150);
        $hintLabel.text("Collapse");
      },
      error: function () {
        $node.removeClass("expanded");
        $hintLabel.text(originalLabel);
        if (typeof erroralert === "function") {
          erroralert("Could not load this member's positions. Try again.");
        }
      },
    });
  }

  // Only Income/Booked boxes carry data-id and are clickable — clicking
  // drills into that buyer's own position history. Retopup boxes are
  // deliberately never expandable (see .tt-child > .tt-node comment in
  // team-tree.blade.php for why); their buyer is shown via the Details
  // toggle below instead.
  $container.on("click", ".tt-node-real[data-id]", function (e) {
    if ($(e.target).closest(".tt-details-toggle").length) {
      return; // the Details toggle below handles its own click separately
    }
    toggleNode($(this));
  });

  $container.on("keydown", ".tt-node-real[data-id]", function (e) {
    if ($(e.target).closest(".tt-details-toggle").length) {
      return;
    }
    if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      toggleNode($(this));
    }
  });

  // Retopup's "Details" toggle — purely a local show/hide for the
  // supplementary "Paid by" line, independent of (and never triggering) the
  // card's own Expand-into-buyer's-tree click above.
  function toggleDetails($toggle) {
    // $toggle is the <span> itself — .tt-node-details is a sibling of its
    // *wrapping* .tt-node-date div, not of the span, so this has to step up
    // one level first. next() straight off $toggle only ever finds the
    // chevron <i> beside it, never the details block.
    const $details = $toggle.closest(".tt-node-date").next(".tt-node-details");
    $toggle.toggleClass("open");
    $details.slideToggle(120);
  }

  $container.on("click", ".tt-details-toggle", function (e) {
    e.stopPropagation();
    toggleDetails($(this));
  });

  $container.on("keydown", ".tt-details-toggle", function (e) {
    if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      e.stopPropagation();
      toggleDetails($(this));
    }
  });

  // Cycle pagination (10/25/50/100 per screen) — works the same for any
  // slot's own root tree and any AJAX-expanded child, since all of them
  // render the same .tt-children element with data-parent/data-slot on it.
  // Replacing that whole element with the freshly-fetched copy also updates
  // its data-cycle-page/data-per-page for the next click, no manual
  // bookkeeping needed. Delegated on the shared #tt-slots-container so this
  // keeps working after any replace, across every one of the 12 sections.
  function loadCyclePage($childrenDiv, page) {
    const parentId = $childrenDiv.data("parent");
    const slot = $childrenDiv.data("slot");
    const perPage = $childrenDiv.find(".tt-cycle-per-page").val() || 10;

    $.ajax({
      type: "GET",
      url: BASEPATH + "/team-tree/children/" + parentId,
      data: { slot: slot, per_page: perPage, page: page },
      dataType: "html",
      success: function (html) {
        $childrenDiv.replaceWith(html);
      },
      error: function () {
        if (typeof erroralert === "function") {
          erroralert("Could not load that page. Try again.");
        }
      },
    });
  }

  $container.on("click", ".tt-cycle-prev:not(:disabled)", function () {
    const $childrenDiv = $(this).closest(".tt-children");
    const currentPage = parseInt($childrenDiv.data("cycle-page"), 10) || 1;
    loadCyclePage($childrenDiv, Math.max(1, currentPage - 1));
  });

  $container.on("click", ".tt-cycle-next:not(:disabled)", function () {
    const $childrenDiv = $(this).closest(".tt-children");
    const currentPage = parseInt($childrenDiv.data("cycle-page"), 10) || 1;
    loadCyclePage($childrenDiv, currentPage + 1);
  });

  $container.on("change", ".tt-cycle-per-page", function () {
    const $childrenDiv = $(this).closest(".tt-children");
    loadCyclePage($childrenDiv, 1);
  });

  // Top-level per-slot section expand/collapse — 11 of the 12 sections
  // start collapsed with an empty .tt-children-slot placeholder (Slot 1
  // renders open+loaded already, from the initial page load, for a fast
  // first paint). Opening a section for the first time lazy-loads that
  // slot's own root tree via the exact same teamTreeChildren() endpoint
  // toggleNode() above already uses for drilling into a member's positions
  // — called here against $root->id instead.
  $container.on("click", ".tt-slot-section-header", function () {
    const $header = $(this);
    const $section = $header.closest(".tt-slot-section");
    const $body = $section.find(".tt-slot-section-body").first();
    const $placeholder = $body.find(".tt-children-slot").first();

    const opening = !$section.hasClass("tt-slot-open");
    $section.toggleClass("tt-slot-open");
    $header.attr("aria-expanded", opening ? "true" : "false");

    if ($placeholder.attr("data-loaded") === "1") {
      $body.slideToggle(150);
      return;
    }

    if (!opening) {
      // Never happens in practice (an unloaded section is always closed
      // already), but guards against toggling closed something that was
      // never opened/loaded.
      return;
    }

    $body.show();
    const parentId = $placeholder.data("parent");
    const slotNumber = $placeholder.data("slot");

    $.ajax({
      type: "GET",
      url: BASEPATH + "/team-tree/children/" + parentId,
      data: { slot: slotNumber },
      dataType: "html",
      success: function (html) {
        $placeholder.html(html).attr("data-loaded", "1").hide().slideDown(150);
      },
      error: function () {
        $section.removeClass("tt-slot-open");
        $header.attr("aria-expanded", "false");
        $body.hide();
        if (typeof erroralert === "function") {
          erroralert("Could not load this slot's tree. Try again.");
        }
      },
    });
  });

  $container.on("keydown", ".tt-slot-section-header", function (e) {
    if (e.key === "Enter" || e.key === " ") {
      e.preventDefault();
      $(this).trigger("click");
    }
  });
});
