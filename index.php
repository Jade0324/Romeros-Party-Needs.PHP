<?php
require_once 'includes/db.php';
$pageTitle = "Home | Romero's Party Needs";
$activePage = "home";
require_once 'includes/header.php';
?>

    <header class="hero">
      <div class="hero-slides">
        <img
          class="hero-slide is-active"
          <?php echo wide_photo('rpn-tbch-4.jpg'); ?>
          alt="Elegant banquet hall setup by Romero's Party Needs"
        />
        <img
          class="hero-slide"
          <?php echo wide_photo('sf-org.jpg'); ?>
          alt="Coordinators with a newlywed couple"
          decoding="async"
        />
        <img
          class="hero-slide"
          <?php echo wide_photo('sf-host.jpg'); ?>
          alt="Event host on stage at a party"
          decoding="async"
        />
      </div>

      <div class="container hero-grid">
        <div class="hero-copy">
          <span class="eyebrow eyebrow--light">Rentals &middot; Hosting &middot; Organizing</span>
          <h1 class="hero-title">Make your event unforgettable</h1>
          <p class="hero-sub">
            Tables, chairs, tents, and signage for the setup — plus the hosts
            and organizers to run the day. One family business, everything your
            celebration needs.
          </p>
          <div class="hero-actions">
            <a href="book.php" class="btn-primary">Book your event</a>
            <a href="services.php" class="btn-ghost">See rentals &amp; services</a>
          </div>
          <div class="hero-stats">
            <span class="stat-chip">10+ years</span>
            <span class="stat-chip">500+ events</span>
            <span class="stat-chip">Family-run</span>
          </div>
        </div>
      </div>

      <div class="hero-dots">
        <button type="button" class="hero-dot is-active" aria-label="Show slide 1" aria-current="true"></button>
        <button type="button" class="hero-dot" aria-label="Show slide 2"></button>
        <button type="button" class="hero-dot" aria-label="Show slide 3"></button>
        <button type="button" class="hero-pause" aria-label="Pause slideshow" hidden></button>
      </div>
    </header>

    <section class="section intro">
      <div class="container split">
        <div class="split-copy reveal">
          <span class="eyebrow">Every detail, handled</span>
          <h2 class="section-title">Be a guest at your own party.</h2>
          <p>
            What drives us is making someone else's celebration easier, so you
            get to actually be at your own party instead of running it.
          </p>
          <a href="about.php" class="link-arrow">Our story</a>
        </div>
        <div class="split-media reveal">
          <img
            loading="lazy" decoding="async"
            src="assets/img/rpn-tbch-2.jpg"
            alt="Poolside reception seating in pink"
          />
        </div>
      </div>
    </section>

    <section class="section section--dark">
      <div class="container">
        <div class="section-head section-head--center reveal">
          <span class="eyebrow">What we do</span>
          <h2 class="section-title">Everything your celebration needs</h2>
        </div>

        <div class="tiles">
          <a class="tile reveal" href="services.php#rentals">
            <img
              loading="lazy" decoding="async"
              src="assets/img/rpn-tbch-5.jpg"
              alt="Table and chair rental setup by Romero's Party Needs"
            />
            <div class="tile-body">
              <h3>Party rentals</h3>
              <p>
                Tables, chairs, tents, catering setups, and custom signage for
                any occasion.
              </p>
              <span class="tile-link">See prices</span>
            </div>
          </a>
          <a class="tile tile--host reveal" href="services.php#professional">
            <img
              loading="lazy" decoding="async"
              src="assets/img/sf-host.jpg"
              alt="Event host on stage at a party"
            />
            <div class="tile-body">
              <h3>Event hosting</h3>
              <p>
                Professional hosts who keep guests entertained and the program
                moving smoothly.
              </p>
              <span class="tile-link">Learn more</span>
            </div>
          </a>
          <a class="tile tile--org reveal" href="services.php#professional">
            <img
              loading="lazy" decoding="async"
              src="assets/img/sf-org.jpg"
              alt="Event organizers with a newlywed couple"
            />
            <div class="tile-body">
              <h3>Event organizers</h3>
              <p>
                Wedding and party organizers who handle the details so you can
                enjoy the day.
              </p>
              <span class="tile-link">Learn more</span>
            </div>
          </a>
        </div>
      </div>
    </section>

    <!-- How booking works: the online booking system, in the style of the
         numbered rental grid on the Services page. -->
    <section class="section section--paper how-it-works">
      <div class="container">
        <div class="section-head section-head--center reveal">
          <span class="eyebrow">Book online</span>
          <h2 class="section-title">How booking works</h2>
        </div>
        <ol class="steps">
          <li class="step reveal">
            <span class="step-num">01</span>
            <h3>Pick your date</h3>
            <p>The calendar shows which dates are open. We need at least <?php echo MIN_LEAD_DAYS; ?> days' notice.</p>
          </li>
          <li class="step reveal">
            <span class="step-num">02</span>
            <h3>Choose what you need</h3>
            <p>See exactly how many chairs, tables, tents and hosts are free on your date, with live pricing.</p>
          </li>
          <li class="step reveal">
            <span class="step-num">03</span>
            <h3>We confirm &amp; set up</h3>
            <p>We confirm your booking, schedule an ocular visit if needed, and our crew sets up before your event.</p>
          </li>
        </ol>
        <div class="steps-cta">
          <a href="book.php" class="btn-primary">Start a booking</a>
        </div>
      </div>
    </section>

    <section class="section mini-gallery">
      <div class="container">
        <div class="section-head section-head--center reveal">
          <span class="eyebrow">Our work</span>
          <h2 class="section-title">A few recent setups</h2>
        </div>
        <div class="gallery-grid">
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async"
              src="assets/img/rpn-bd-2.jpg"
              alt="Birthday backdrop and balloon decor"
            />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async"
              src="assets/img/rpn-tbch-2.jpg"
              alt="Poolside reception seating in pink"
            />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async"
              src="assets/img/rpn-tbch.jpg"
              alt="Christmas party table setup in red and green"
            />
          </div>
          <div class="gallery-item reveal">
            <img loading="lazy" decoding="async"
              src="assets/img/rpn-tbch-3.jpg"
              alt="Poolside patio seating setup"
            />
          </div>
        </div>
      </div>
    </section>

    <a class="marquee" href="contact.php" aria-label="Get in touch">
      <div class="marquee-track" aria-hidden="true">
        <div class="marquee-group">
          <span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span>
        </div>
        <div class="marquee-group">
          <span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span><span>Get in touch</span>
        </div>
      </div>
    </a>

<?php require_once 'includes/footer.php'; ?>
