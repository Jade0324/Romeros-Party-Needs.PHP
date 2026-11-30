<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

if (!isset($pageTitle)) { $pageTitle = "Romero's Party Needs"; }
if (!isset($activePage)) { $activePage = ""; }
$isLoggedIn = isset($_SESSION['user_id']);
?>
<!doctype html>
<html lang="en">
<head>
  <meta charset="UTF-8" />
  <meta name="viewport" content="width=device-width, initial-scale=1.0" />
  <title><?php echo $pageTitle; ?></title>

  <script>document.documentElement.className += ' js';</script>

  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet" />
  <link rel="preconnect" href="https://fonts.googleapis.com" />
  <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin />
  <link href="https://fonts.googleapis.com/css2?family=Cormorant+Garamond:ital,wght@0,400;0,500;0,600;1,400;1,500&family=Jost:wght@300;400;500;600&display=swap" rel="stylesheet" />
  <link rel="stylesheet" href="assets/css/style.css" />
</head>
<body>
  <nav class="navbar navbar-expand-xl site-nav">
    <div class="container">
      <a class="navbar-brand" href="index.php">Romero's Party Needs</a>
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto align-items-xl-center">
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'home' ? 'active' : ''; ?>" href="index.php">Home</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'services' ? 'active' : ''; ?>" href="services.php">Services &amp; Rentals</a>
          </li>
          <li class="nav-item">
            <a class="nav-link <?php echo $activePage === 'about' ? 'active' : ''; ?>" href="about.php">About Us</a>
          </li>

          <?php if ($isLoggedIn): ?>
            <li class="nav-item nav-item--util">
              <span class="nav-link nav-link--util nav-user">
                <?php echo htmlspecialchars($_SESSION['user_email']); ?>
              </span>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link--util" href="logout.php">Log out</a>
            </li>
          <?php else: ?>
            <li class="nav-item nav-item--util">
              <a class="nav-link nav-link--util <?php echo $activePage === 'login' ? 'active' : ''; ?>" href="login.php">Log in</a>
            </li>
            <li class="nav-item">
              <a class="nav-link nav-link--util <?php echo $activePage === 'signup' ? 'active' : ''; ?>" href="signup.php">Sign up</a>
            </li>
          <?php endif; ?>

          <li class="nav-item nav-item--cta">
            <a class="nav-cta <?php echo $activePage === 'contact' ? 'active' : ''; ?>" href="contact.php">Inquire Now</a>
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <main class="site-main">
