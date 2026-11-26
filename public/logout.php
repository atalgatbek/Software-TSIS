<?php
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

start_session();
no_store();

// Logout only through POST with a valid CSRF token, so another site cannot
// log the user out with a simple link or image.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && Csrf::verify($_POST['csrf_token'] ?? null)) {
    Auth::logout();
    View::redirect($i18n->url('/login.php') . '&logged_out=1');
}
View::redirect($i18n->url('/'));
