$(document).ready(function () {
  // Single page-load reveal for the hero content (title, subtitle, button).
  // Kept as one deliberate moment rather than animating every element.
  $(".hero-copy").addClass("is-visible");

  var prefersReducedMotion =
    window.matchMedia &&
    window.matchMedia("(prefers-reduced-motion: reduce)").matches;

  // Navbar — transparent over the hero, solid black once the page scrolls.
  var $nav = $(".site-nav");
  function syncNav() {
    $nav.toggleClass("is-scrolled", $(window).scrollTop() > 40);
  }
  syncNav();
  $(window).on("scroll", syncNav);

  // Mobile menu — keep the bar solid while the menu is open.
  var navCollapse = document.getElementById("navbarNav");
  if (navCollapse) {
    navCollapse.addEventListener("show.bs.collapse", function () {
      $nav.addClass("is-open");
    });
    navCollapse.addEventListener("hidden.bs.collapse", function () {
      $nav.removeClass("is-open");
    });
  }

  // Home hero slider — only runs on index.php (needs 2+ slides).
  var $slides = $(".hero-slide");
  var $dots = $(".hero-dot");
  if ($slides.length > 1) {
    var current = 0;
    var timer = null;

    var showSlide = function (i) {
      current = (i + $slides.length) % $slides.length;
      $slides.removeClass("is-active").eq(current).addClass("is-active");
      $dots.removeClass("is-active").eq(current).addClass("is-active");
    };

    var startTimer = function () {
      if (prefersReducedMotion) {
        return;
      }
      clearInterval(timer);
      timer = setInterval(function () {
        showSlide(current + 1);
      }, 6500);
    };

    $dots.on("click", function () {
      showSlide($(this).index());
      startTimer();
    });

    startTimer();
  }

  // Scroll reveal for sections marked .reveal.
  var $reveals = $(".reveal");
  if ($reveals.length) {
    if ("IntersectionObserver" in window) {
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

// Contact form validation — only runs on contact.php
  var $form = $("#contactForm");
  if ($form.length) {
    var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;

    $form.on("submit", function (e) {
      var isValid = true;

      $form.find("[required]").each(function () {
        var $field = $(this);
        var $row = $field.closest(".form-row");
        var value = $.trim($field.val());
        var fieldIsValid = value.length > 0;

        if (fieldIsValid && $field.attr("type") === "email") {
          fieldIsValid = emailPattern.test(value);
        }

        $row.toggleClass("has-error", !fieldIsValid);
        if (!fieldIsValid) {
          isValid = false;
        }
      });

      // Only block the submit when something's actually wrong. If it's
      // valid, let the browser POST to contact.php as normal — PHP
      // handles saving it and showing the success/error message.
      if (!isValid) {
        e.preventDefault();
      }
    });

    // Clear a field's error state as soon as the person starts fixing it.
    $form.on("input", "input, textarea", function () {
      $(this).closest(".form-row").removeClass("has-error");
    });
  }

  // Signup form validation — only runs on signup.php.
  var $signupForm = $("#signupForm");
  if ($signupForm.length) {
    $signupForm.on("submit", function (e) {
      var isValid = true;
      var emailPattern = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
      var $password = $("#password");
      var $confirm = $("#confirm_password");

      $signupForm.find("[required]").each(function () {
        var $field = $(this);
        var $row = $field.closest(".form-row");
        var value = $.trim($field.val());
        var fieldIsValid = value.length >= (parseInt($field.attr("minlength"), 10) || 0) && value.length > 0;

        if (fieldIsValid && $field.attr("type") === "email") {
          fieldIsValid = emailPattern.test(value);
        }

        $row.toggleClass("has-error", !fieldIsValid);
        if (!fieldIsValid) {
          isValid = false;
        }
      });

      if ($password.val() !== $confirm.val()) {
        $confirm.closest(".form-row").addClass("has-error");
        isValid = false;
      }

      if (!isValid) {
        e.preventDefault();
      }
    });

    $signupForm.on("input", "input", function () {
      $(this).closest(".form-row").removeClass("has-error");
    });
  }

  // Login form validation — only runs on login.php.
  var $loginForm = $("#loginForm");
  if ($loginForm.length) {
    $loginForm.on("submit", function (e) {
      var isValid = true;

      $loginForm.find("[required]").each(function () {
        var $field = $(this);
        var $row = $field.closest(".form-row");
        var fieldIsValid = $.trim($field.val()).length > 0;

        $row.toggleClass("has-error", !fieldIsValid);
        if (!fieldIsValid) {
          isValid = false;
        }
      });

      if (!isValid) {
        e.preventDefault();
      }
    });

    $loginForm.on("input", "input", function () {
      $(this).closest(".form-row").removeClass("has-error");
    });
  }
});
