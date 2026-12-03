<?php
// Shown for any address inside the site that doesn't exist (see the rewrite
// rule at the bottom of .htaccess), so a typo lands on a page in the site's
// own design instead of Apache's plain "Not Found" screen.
require_once 'includes/db.php';

render_error_page(404, 'Page not found', "We couldn't find that page. It may have moved, or the address may have a typo.");
