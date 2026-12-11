<?php
// This file expects $conn (from db.php) to already exist before it's included.
/** @var mysqli $conn  Tells the code editor where $conn comes from. */

$formSubmitted = false;
$formSuccess = false;
$formError = "";

// After a successful send we redirect back here (POST → redirect → GET), so
// pressing F5 on the thank-you page can't send the inquiry twice (QA Dec 11).
if ($_SERVER['REQUEST_METHOD'] === 'GET' && !empty($_SESSION['contact_sent'])) {
    unset($_SESSION['contact_sent']);
    $formSubmitted = true;
    $formSuccess = true;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['contact_submit'])) {
    require_csrf();
    $formSubmitted = true;

    // Basic sanitization — trim whitespace (output is always escaped via e()).
    $name = post_str('name');
    $email = post_str('email');
    $phone = post_str('phone');
    $eventDateRaw = post_str('eventDate');
    $message = post_str('message');
    $eventDate = $eventDateRaw !== '' ? clean_date($eventDateRaw) : null;

    if (honeypot_tripped()) {
        // Silently discard automated bot submissions without polluting inquiries.
        $formSuccess = true;
        $_POST = [];
    } elseif ($name === '' || $email === '' || $eventDateRaw === '' || $message === '') {
        // Event date is required (team decision, PR #2) so every inquiry can be
        // checked against the calendar.
        $formError = "Please fill in your name, email, event date, and message.";
    } elseif (mb_strlen($name) > 100 || mb_strlen($email) > 150 || mb_strlen($phone) > 30 || mb_strlen($message) > 5000) {
        $formError = "One of your fields is too long. Please shorten it and try again.";
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $formError = "That email address doesn't look valid.";
    } elseif ($phone !== '' && !valid_phone($phone)) {
        $formError = "Please enter your phone number using numbers only, e.g. 0917 123 4567.";
    } elseif (!$eventDate) {
        $formError = "That event date doesn't look valid.";
    } elseif ($eventDate < today()) {
        $formError = "That event date has already passed. Please pick today or a later date.";
    } else {
        // Link the inquiry to the account if they're logged in, so the
        // admin can see it next to that customer's bookings.
        $userId = is_logged_in() ? current_user_id() : null;

        // Prepared statement — keeps user input out of the raw SQL string,
        // which is what protects this against SQL injection.
        db_exec(
            $conn,
            "INSERT INTO inquiries (user_id, name, email, phone, event_date, inquiry) VALUES (?, ?, ?, ?, ?, ?)",
            "isssss",
            [$userId, $name, $email, $phone ?: null, $eventDate, $message]
        );
        $_SESSION['contact_sent'] = true;
        redirect('contact.php');
    }
}
