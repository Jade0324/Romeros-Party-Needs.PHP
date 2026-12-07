// ==========================================================================
// Booking page (book.php)
//   1. Availability calendar   -> api/calendar.php
//   2. Live stock per date      -> api/availability.php
//   3. Quantity +/- controls and the running total in the summary panel
// The server re-checks everything when the form is submitted, so this is
// about giving instant feedback, not about security.
// ==========================================================================
$(function () {
  var $form = $("#bookingForm");
  if (!$form.length) return;

  var api = RPN.baseUrl + "api/";
  var $date = $("#event_date");
  var $cal = $("#bookingCalendar");
  var $status = $("#dateStatus");
  var todayStr = (window.RPN && RPN.today) || new Date().toISOString().slice(0, 10);
  var calMonth = ($date.val() || todayStr).slice(0, 7);
  var thisMonth = todayStr.slice(0, 7);
  var dateOk = false;
  var exclude = $form.data("exclude") || ""; // set when editing a booking
  var calSeq = 0;
  var availSeq = 0;
  var $submitBtn = $("#submitBooking");
  var submitLabel = $submitBtn.text();

  // ---- 1. Calendar --------------------------------------------------------
  function shiftMonth(month, delta) {
    var parts = month.split("-");
    var d = new Date(parseInt(parts[0], 10), parseInt(parts[1], 10) - 1 + delta, 1);
    return d.getFullYear() + "-" + ("0" + (d.getMonth() + 1)).slice(-2);
  }

  var stateLabels = {
    open: "Open",
    limited: "Almost fully booked",
    full: "Fully booked",
    blocked: "Closed",
    unavailable: "Not available",
  };

  function renderCalendar(month) {
    var seq = ++calSeq;
    $.getJSON(api + "calendar.php", { month: month })
      .done(function (data) {
        if (seq !== calSeq) return;
        calMonth = month;
        $cal.find(".cal-label").text(data.label);
        $cal.find('.cal-nav[data-dir="-1"]').prop("disabled", month <= thisMonth);

        var $grid = $cal.find(".cal-grid").empty();
        $.each(["S", "M", "T", "W", "T", "F", "S"], function (_, d) {
          $grid.append($('<span class="cal-wd">').text(d));
        });
        for (var i = 0; i < data.first_weekday; i++) {
          $grid.append('<span class="cal-day is-pad"></span>');
        }
        $.each(data.days, function (date, state) {
          var $day = $('<button type="button" class="cal-day">')
            .addClass("is-" + state)
            .text(parseInt(date.slice(8), 10))
            .attr({ "data-date": date, title: stateLabels[state] });
          var isOwnDate = exclude && date === $form.data("keep-date");
          if (!isOwnDate && (state === "unavailable" || state === "full" || state === "blocked")) {
            $day.prop("disabled", true);
          }
          if (date === $date.val()) $day.addClass("is-selected");
          $grid.append($day);
        });
      })
      .fail(function () {
        if (seq !== calSeq) return;
        $cal.find(".cal-label").text("Calendar unavailable");
      });
  }

  $cal.on("click", ".cal-nav", function () {
    renderCalendar(shiftMonth(calMonth, parseInt($(this).data("dir"), 10)));
  });

  $cal.on("click", ".cal-day:not(.is-pad)", function () {
    $date.val($(this).data("date")).trigger("change");
  });

  // ---- 2. Availability for the chosen date --------------------------------
  function loadAvailability() {
    var date = $date.val();
    $cal.find(".cal-day").removeClass("is-selected").filter('[data-date="' + date + '"]').addClass("is-selected");
    if (!date) return;
    if (date.slice(0, 7) !== calMonth) renderCalendar(date.slice(0, 7));

    var seq = ++availSeq;
    $status.removeClass("is-ok is-error").text("Checking availability…");

    $.getJSON(api + "availability.php", { date: date, exclude: exclude })
      .done(function (data) {
        if (seq !== availSeq) return;
        dateOk = data.ok;
        if (data.ok) {
          var left = data.max_bookings - data.bookings_on_date;
          $status.addClass("is-ok").text("✓ " + data.date_label + " is open (" + left + " of " + data.max_bookings + " crew slots left)");
        } else {
          $status.addClass("is-error").text(data.error);
        }
        $("#summaryDate").text(data.date_label);
        $("#itemsNote").text("");

        // Rental items: cap each quantity at what's free on this date.
        $(".item-row").each(function () {
          var $row = $(this);
          var id = $row.data("item-id");
          var info = data.items[id] || { available: 0 };
          var $input = $row.find(".qty-input");
          $input.attr("max", info.available);
          $row.toggleClass("is-out", info.available === 0);
          $row.find(".avail-badge").text(info.available === 0 ? "Fully booked" : info.available + " available");

          if (parseInt($input.val(), 10) > info.available) {
            $input.val(info.available);
            $row.addClass("was-reduced");
            setTimeout(function () { $row.removeClass("was-reduced"); }, 2500);
          }
        });

        // Services: disable any whose team is fully booked that day.
        $(".service-option[data-service-id]").each(function () {
          var $opt = $(this);
          var info = data.services[$opt.data("service-id")] || { remaining: 0, capacity: 0 };
          var $box = $opt.find("input");
          var full = info.remaining < 1;
          $opt.toggleClass("is-full", full);
          $box.prop("disabled", full);
          if (full) $box.prop("checked", false);
          $opt.find(".service-slot").text(full ? "Fully booked on this date" : info.remaining + " of " + info.capacity + " available");
        });

        updateSummary();
      })
      .fail(function () {
        if (seq !== availSeq) return;
        dateOk = false;
        $status.addClass("is-error").text("Couldn't check availability. Is the server running?");
      });
  }

  $date.on("change", loadAvailability);

  // ---- 3. Quantities and the running total --------------------------------
  function clamp($input) {
    var max = parseInt($input.attr("max"), 10);
    var v = parseInt($input.val(), 10) || 0;
    if (v < 0) v = 0;
    if (!isNaN(max) && v > max) v = max;
    $input.val(v);
  }

  $form.on("click", ".qty-btn", function () {
    var $input = $(this).siblings(".qty-input");
    $input.val((parseInt($input.val(), 10) || 0) + parseInt($(this).data("step"), 10));
    clamp($input);
    updateSummary();
  });

  $form.on("change input", ".qty-input", function (e) {
    if (e.type === "change") clamp($(this));
    updateSummary();
  });
  $form.on("change", ".service-option[data-service-id] input", updateSummary);

  function updateSummary() {
    var $lines = $("#summaryLines").empty();
    var itemsTotal = 0;
    var hasItems = false;
    var servicesTotal = 0;

    $(".qty-input").each(function () {
      var qty = parseInt($(this).val(), 10) || 0;
      if (qty > 0) {
        hasItems = true;
        var subtotal = qty * parseFloat($(this).data("price"));
        itemsTotal += subtotal;
        $lines.append(
          $("<li>").append(
            $("<span>").text($(this).data("name") + " × " + qty),
            $("<span>").text(formatMoney(subtotal))
          )
        );
      }
    });
    $(".service-option[data-service-id] input:checked").each(function () {
      var price = parseFloat($(this).data("price"));
      servicesTotal += price;
      $lines.append($("<li>").append($("<span>").text($(this).data("name")), $("<span>").text(formatMoney(price))));
    });

    if (!$lines.children().length) {
      $lines.append('<li class="summary-empty">Nothing added yet.</li>');
    }

    var delivery = hasItems ? RPN.deliveryFee : 0;
    var total = itemsTotal + servicesTotal + delivery;
    $("#summaryDelivery").text(formatMoney(delivery));
    $("#summaryTotal").text(formatMoney(total));
    $("#summaryDown").text(formatMoney(total * RPN.downPaymentRate));
  }

  // Friendly hint: how many chairs/tables the guest count usually needs,
  // plus a one-click helper to pre-fill available chairs and round tables.
  var $suggestBtn = $("#suggestFromGuests");
  $("#guest_count").on("input", function () {
    var guests = parseInt($(this).val(), 10) || 0;
    $("#guestHint").text(
      guests > 0 ? "Tip: " + guests + " guests usually need " + guests + " chairs and " + Math.ceil(guests / 10) + " round tables." : ""
    );
    $suggestBtn.prop("hidden", !(guests > 0 && guests <= 2000));
    // Show the count in the summary so it's checked before submitting.
    $("#summaryGuests").text(guests > 0 ? guests + (guests === 1 ? " guest" : " guests") : "").prop("hidden", !(guests > 0));
  }).trigger("input");

  $suggestBtn.on("click", function () {
    var guests = parseInt($("#guest_count").val(), 10) || 0;
    if (guests < 1) return;
    var tablesNeeded = Math.ceil(guests / 10);
    var $chair = $(".qty-input").filter(function () {
      return /monobloc|chair/i.test($(this).data("name") || "") && !/kiddie/i.test($(this).data("name") || "");
    }).first();
    var $table = $(".qty-input").filter(function () {
      return /round table/i.test($(this).data("name") || "");
    }).first();

    [$chair, $table].forEach(function ($el, idx) {
      if (!$el.length) return;
      $el.val(idx === 0 ? guests : tablesNeeded);
      clamp($el);
      var $row = $el.closest(".item-row").addClass("was-reduced");
      setTimeout(function () { $row.removeClass("was-reduced"); }, 1800);
    });
    updateSummary();
  });

  // ---- Quick-start event packages -----------------------------------------
  $form.on("click", ".apply-package-btn", function () {
    var raw = $(this).attr("data-package");
    if (!raw) return;
    var pkg;
    try {
      pkg = JSON.parse(raw);
    } catch (err) {
      return;
    }

    if (pkg.event_type) {
      $("#event_type").val(pkg.event_type);
    }
    if (pkg.guest_count > 0) {
      $("#guest_count").val(pkg.guest_count).trigger("input");
    }

    var notes = [];
    $(".qty-input").val(0);
    var wantedItems = pkg.items || {};
    $.each(wantedItems, function (itemId, qty) {
      var $row = $('.item-row[data-item-id="' + itemId + '"]');
      var $input = $row.find(".qty-input");
      if (!$input.length) return;
      var max = parseInt($input.attr("max"), 10);
      var applied = parseInt(qty, 10) || 0;
      if (!isNaN(max) && applied > max) {
        notes.push($input.data("name") + " capped at " + max + " available");
        applied = max;
      }
      $input.val(applied);
      if (applied > 0) {
        $row.addClass("was-reduced");
        setTimeout(function () { $row.removeClass("was-reduced"); }, 1800);
      }
    });

    var wantedServices = pkg.services || [];
    $(".service-option[data-service-id]").each(function () {
      var $opt = $(this);
      var sid = parseInt($opt.data("service-id"), 10);
      if (isNaN(sid)) return;
      var $box = $opt.find("input");
      if (!$box.length) return;
      var want = $.inArray(sid, wantedServices) !== -1;
      if (want && $box.prop("disabled")) {
        notes.push($box.data("name") + " is fully booked on this date");
        $box.prop("checked", false);
      } else {
        $box.prop("checked", want);
      }
    });

    updateSummary();

    var msg = 'Applied "' + pkg.name + '".';
    if (notes.length) {
      msg += " Adjusted for availability: " + notes.join("; ") + ".";
    } else if (!$date.val()) {
      msg += " Pick an event date below to verify live stock.";
    }
    $("#packageStatus").text(msg);
  });

  // Restore submit button text if returning via browser Back button.
  $(window).on("pageshow", function () {
    $submitBtn.prop("disabled", false).text(submitLabel);
  });

  // ---- Client-side checks before submitting -------------------------------
  // A field with a problem gets the red line (.form-row.has-error, same as
  // the contact and signup forms); it clears as soon as the field is changed.
  function markField(selector, bad) {
    $(selector).closest(".form-row").toggleClass("has-error", !!bad);
  }
  $form.on("input change", ".form-row.has-error input, .form-row.has-error select", function () {
    $(this).closest(".form-row").removeClass("has-error");
  });

  $form.on("submit", function (e) {
    var problems = [];
    markField("#event_date", !$date.val() || !dateOk);
    if (!$date.val()) problems.push("Choose an event date.");
    else if (!dateOk) problems.push($status.text() || "That date can't be booked.");
    markField("#event_type", !$("#event_type").val());
    if (!$("#event_type").val()) problems.push("Choose the type of event.");
    markField("#guest_count", !(parseInt($("#guest_count").val(), 10) > 0));
    if (!(parseInt($("#guest_count").val(), 10) > 0)) problems.push("Enter the number of guests.");
    markField("#venue_address", !$.trim($("#venue_address").val()));
    if (!$.trim($("#venue_address").val())) problems.push("Enter the venue address.");

    var setup = $("#setup_time").val(), start = $("#event_start").val(), end = $("#event_end").val();
    var timesBad = !setup || !start || !end || !(setup < start && start < end);
    markField("#setup_time", !setup || (timesBad && setup && start && end));
    markField("#event_start", !start || (timesBad && setup && start && end));
    markField("#event_end", !end || (timesBad && setup && start && end));
    if (!setup || !start || !end) problems.push("Fill in the setup, start and end times.");
    else if (!(setup < start && start < end)) problems.push("Setup must be before the event starts, and the event must end after it starts.");

    var hasItems = $(".qty-input").filter(function () { return parseInt($(this).val(), 10) > 0; }).length > 0;
    if (!hasItems && !$(".service-option[data-service-id] input:checked").length) problems.push("Add at least one rental item or service.");

    $form.find(".form-errors.js-errors").remove();
    if (problems.length) {
      e.preventDefault();
      var $box = $('<div class="form-errors js-errors" role="alert"><strong>Please fix the following:</strong><ul></ul></div>');
      $.each(problems, function (_, p) { $box.find("ul").append($("<li>").text(p)); });
      $form.prepend($box);
      $("html, body").animate({ scrollTop: $box.offset().top - 90 }, 300);
    } else {
      $("#submitBooking").prop("disabled", true).text("Submitting…");
    }
  });

  // ---- Start up --------------------------------------------------------
  renderCalendar(calMonth);
  if ($date.val()) loadAvailability();
  updateSummary();
});
