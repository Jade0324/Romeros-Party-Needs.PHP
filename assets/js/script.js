// ==========================================================================
// Site-wide jQuery: navbar, hero slider, scroll reveal (Tomas's design),
// form validation, confirm prompts, double-submit guard, flash messages.
// Page-specific code lives in booking.js, appointment.js and services.js
// (loaded only on those pages via $pageScripts).
// ==========================================================================
$(document).ready(function () {
  // Single page-load reveal for the hero content (title, subtitle, button).
  // Kept as one deliberate moment rather than animating every element.
  $(".hero-copy").addClass("is-visible");

  var prefersReducedMotion =
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // ------------------------------------------------------------------------
  // Navbar: see-through over the hero, solid black once the page scrolls.
  // (Pages with body.nav-solid start solid; see style.css.)
  // ------------------------------------------------------------------------
  var $nav = $(".site-nav");
  function syncNav() {
    $nav.toggleClass("is-scrolled", $(window).scrollTop() > 40);
  }
  syncNav();
  $(window).on("scroll", syncNav);

  // Mobile menu: keep the bar solid while the menu is open.
  var navCollapse = document.getElementById("navbarNav");
  if (navCollapse) {
    navCollapse.addEventListener("show.bs.collapse", function () {
      $nav.addClass("is-open");
    });
    navCollapse.addEventListener("hidden.bs.collapse", function () {
      $nav.removeClass("is-open");
    });
  }

  // ------------------------------------------------------------------------
  // Home hero slider: only runs when there are 2+ slides (index.php).
  // ------------------------------------------------------------------------
  var $slides = $(".hero-slide");
  var $dots = $(".hero-dot");
  var $pause = $(".hero-pause");
  if ($slides.length > 1) {
    var current = 0;
    var timer = null;
    var paused = false;

    var showSlide = function (i) {
      current = (i + $slides.length) % $slides.length;
      $slides.removeClass("is-active").eq(current).addClass("is-active");
      $dots.removeClass("is-active").attr("aria-current", null)
        .eq(current).addClass("is-active").attr("aria-current", "true");
    };

    var stopTimer = function () {
      clearInterval(timer);
      timer = null;
    };

    // Auto-advance unless the visitor paused it, asked for reduced motion,
    // or the tab is in the background (no point changing slides unseen).
    var startTimer = function () {
      stopTimer();
      if (prefersReducedMotion || paused || document.hidden) {
        return;
      }
      timer = setInterval(function () {
        showSlide(current + 1);
      }, 6500);
    };

    $dots.on("click", function () {
      showSlide($dots.index(this));
      startTimer();
    });

    // Pause / play button (an auto-moving slideshow must be stoppable).
    // Not needed when motion is reduced, since nothing moves on its own then.
    if (!prefersReducedMotion) {
      $pause.prop("hidden", false).on("click", function () {
        paused = !paused;
        $pause.toggleClass("is-paused", paused)
          .attr("aria-label", paused ? "Play slideshow" : "Pause slideshow");
        startTimer();
      });
    }

    $(document).on("visibilitychange", startTimer);

    startTimer();
  }

  // ------------------------------------------------------------------------
  // Scroll reveal for sections marked .reveal.
  // ------------------------------------------------------------------------
  var $reveals = $(".reveal");
  if ($reveals.length) {
    if ("IntersectionObserver" in window && !prefersReducedMotion) {
      var observer = new IntersectionObserver(
        function (entries) {
          entries.forEach(function (entry) {
            if (entry.isIntersecting) {
              $(entry.target).addClass("is-in");
              observer.unobserve(entry.target);
            }
          });
        },
        { threshold: 0.12, rootMargin: "0px 0px -40px 0px" }
      );
      $reveals.each(function () {
        observer.observe(this);
      });
    } else {
      $reveals.addClass("is-in");
    }
  }

  // ------------------------------------------------------------------------
  // Form validation for any <form class="js-validate"> (contact, signup,
  // login). Checks required fields, email format, minlength, and
  // data-match="#otherField" (for "confirm password").
  // PHP validates everything again on the server — this is just faster
  // feedback for the user.
  // ------------------------------------------------------------------------
  var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
  // Same rule as valid_phone() in includes/functions.php: 7-15 digits, with
  // optional spaces, dashes, brackets and a leading +.
  function isPhone(value) {
    var digits = value.replace(/\D/g, "").length;
    return /^\+?[0-9()\s-]{7,20}$/.test(value) && digits >= 7 && digits <= 15;
  }

  // Phone fields only take digits and + ( ) - and spaces: anything else
  // (letters, symbols) is dropped as it's typed or pasted.
  $(document).on("input", "input[type=tel]", function () {
    var value = this.value;
    var cleaned = value.replace(/[^0-9+()\s-]/g, "");
    if (cleaned === value) return;
    var caret = this.selectionStart - (value.slice(0, this.selectionStart).length - value.slice(0, this.selectionStart).replace(/[^0-9+()\s-]/g, "").length);
    this.value = cleaned;
    try { this.setSelectionRange(caret, caret); } catch (err) {}
  });

  // Count boxes typed as text with inputmode="numeric" (guests): digits only.
  // They're text, not type="number", on purpose: arrow keys and the mouse
  // wheel can't nudge 100 guests to 96 while the page is being scrolled.
  $(document).on("input", "input[inputmode=numeric]", function () {
    var cleaned = this.value.replace(/\D/g, "");
    if (cleaned !== this.value) this.value = cleaned;
  });

  // Number boxes (rental quantities): scrolling the page over a focused box
  // must not change its value, so the box lets go of focus and the page scrolls.
  document.addEventListener("wheel", function (e) {
    var el = document.activeElement;
    if (el && el.type === "number" && el === e.target) el.blur();
  }, { passive: true });

  $("form.js-validate").each(function () {
    var $form = $(this);

    $form.on("submit", function (e) {
      var isValid = true;

      // Required fields, plus phone numbers and dates with a "min" even when
      // they're optional (an optional field may be empty, but not wrong).
      $form.find("[required], input[type=tel], input[type=date][min]").each(function () {
        var $field = $(this);
        var value = $.trim($field.val());
        var minLength = parseInt($field.attr("minlength"), 10) || 0;
        var fieldIsValid = $field.prop("required") ? value.length > 0 && value.length >= minLength : true;

        if (fieldIsValid && value && $field.attr("type") === "email") {
          fieldIsValid = emailPattern.test(value);
        }
        if (fieldIsValid && value && $field.attr("type") === "tel") {
          fieldIsValid = isPhone(value);
        }
        if (fieldIsValid && value && $field.attr("type") === "date" && $field.attr("min")) {
          fieldIsValid = value >= $field.attr("min"); // YYYY-MM-DD compares as text
        }
        if (fieldIsValid && $field.data("match")) {
          fieldIsValid = value === $($field.data("match")).val();
        }

        $field.closest(".form-row").toggleClass("has-error", !fieldIsValid);
        if (!fieldIsValid) {
          isValid = false;
        }
      });

      // Only block the submit when something's actually wrong. If it's
      // valid, let the browser POST as normal — PHP handles saving it and
      // showing the success/error message.
      if (!isValid) {
        e.preventDefault();
        $form.find(".has-error :input").first().trigger("focus");
      }
    });

    // Clear a field's error state as soon as the person starts fixing it.
    $form.on("input", "input, textarea, select", function () {
      $(this).closest(".form-row").removeClass("has-error");
    });
  });

  // ------------------------------------------------------------------------
  // "Are you sure?" prompts. Put data-confirm="message" on a form (asks on
  // submit) or on a single submit button (asks only for that button).
  // ------------------------------------------------------------------------
  $(document).on("click", "button[data-confirm]", function (e) {
    if (!window.confirm($(this).data("confirm"))) {
      e.preventDefault();
    }
  });
  $(document).on("submit", "form[data-confirm]", function (e) {
    if (!window.confirm($(this).data("confirm"))) {
      e.preventDefault();
    }
  });

  // ------------------------------------------------------------------------
  // Double-submit guard: once a form is really on its way (validation and
  // "are you sure?" passed), ignore further clicks so a double-click can't
  // create two bookings or record a payment twice. The buttons are disabled
  // a tick later, after the browser has already read the clicked button's
  // name/value. Re-enabled after a few seconds in case the request stalls.
  // ------------------------------------------------------------------------
  $(document).on("submit", "form", function (e) {
    if (e.isDefaultPrevented()) {
      return;
    }
    var $form = $(this);
    if ($form.data("submitting")) {
      e.preventDefault();
      return;
    }
    $form.data("submitting", true);
    setTimeout(function () {
      $form.find("[type=submit]").prop("disabled", true).addClass("is-busy");
    }, 0);
    setTimeout(function () {
      $form.data("submitting", false).find("[type=submit]").prop("disabled", false).removeClass("is-busy");
    }, 8000);
  });
  // Coming back with the browser's Back button: make the forms usable again.
  $(window).on("pageshow", function () {
    $("form").data("submitting", false).find("[type=submit]").prop("disabled", false).removeClass("is-busy");
  });

  // ------------------------------------------------------------------------
  // Flash messages: dismiss on click, success messages fade out on their own.
  // ------------------------------------------------------------------------
  $(document).on("click", ".flash-close", function () {
    $(this).closest(".flash").fadeOut(200);
  });
  setTimeout(function () {
    $(".flash-success").fadeOut(600);
  }, 6000);
});

// Admin photo fields: show a preview of the chosen file before saving.
$(document).on("change", ".photo-input", function () {
  var file = this.files && this.files[0];
  var $preview = $(this).siblings(".photo-preview");
  if (file && /^image\//.test(file.type)) {
    $preview.attr("src", URL.createObjectURL(file)).prop("hidden", false);
  } else {
    $preview.prop("hidden", true);
  }
});

// Shared helper: format a number as pesos, e.g. 16380 -> "₱16,380.00".
window.formatMoney = function (amount) {
  return (
    (window.RPN ? RPN.currency : "") +
    Number(amount).toLocaleString("en-PH", { minimumFractionDigits: 2, maximumFractionDigits: 2 })
  );
};

// Phones: wide admin tables (5+ columns) turn into one card per row; see
// .data-table--stack in style.css. Each cell gets its column name so the
// card can label it. Tables with a totals footer stay as tables.
$(function () {
  $(".admin-page table.data-table").each(function () {
    var labels = $(this).find("thead th").map(function () {
      return $.trim($(this).text()).replace(/\s+/g, " ");
    }).get();
    if (labels.length < 5 || this.tFoot || $(this).hasClass("rpt-bars")) return;
    $(this).addClass("data-table--stack").find("tbody tr").each(function () {
      $(this).children("td").each(function (i) {
        if (this.colSpan === 1 && labels[i]) $(this).attr("data-label", labels[i]);
      });
    });
  });
});

// Phones: item lists (Qty / Price / Subtotal) hide the unit-price column so
// the subtotals and total fit on screen; see .data-table--fit in style.css.
$(function () {
  $(".data-table").each(function () {
    var labels = $(this).find("thead th").map(function () {
      return $.trim($(this).text()).toLowerCase();
    }).get();
    var col = labels.indexOf("price");
    if (col < 0 || labels.indexOf("subtotal") < 0) return;
    $(this).addClass("data-table--fit").find("thead tr, tbody tr").each(function () {
      $(this).children().eq(col).addClass("col-unit-price");
    });
  });
});

// QA BUG-001: after logging out, the browser's Back button could show the
// previous page from its back/forward cache without asking the server.
// Reload such pages so the server decides again (logged-out visitors are
// sent to the login page).
window.addEventListener("pageshow", function (e) {
  if (e.persisted) window.location.reload();
});

// Show/hide password: every password box gets an eye button on its right.
// The button only switches the box between type="password" and type="text";
// the form and what PHP receives stay the same.
$(function () {
  var eyeOpen = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-7 11-7 11 7 11 7-4 7-11 7S1 12 1 12z"/><circle cx="12" cy="12" r="3"/></svg>';
  var eyeOff = '<svg viewBox="0 0 24 24" width="20" height="20" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 19c-7 0-11-7-11-7a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 7 11 7a18.5 18.5 0 0 1-2.16 3.19M14.12 14.12a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>';

  $("input[type=password]").each(function () {
    var $input = $(this);
    var $btn = $('<button type="button" class="password-toggle" aria-label="Show password" aria-pressed="false"></button>').html(eyeOpen);
    $input.wrap('<span class="password-wrap"></span>').after($btn);
    $btn.on("click", function () {
      var show = $input.attr("type") === "password";
      $input.attr("type", show ? "text" : "password");
      $btn.html(show ? eyeOff : eyeOpen)
        .attr("aria-label", show ? "Hide password" : "Show password")
        .attr("aria-pressed", show ? "true" : "false");
      $input.trigger("focus");
    });
  });
});
