<?php
/*
 * One-time setup: creates the database tables and the two accounts
 * (owner + reviewer). Administrator tool, English only.
 *
 * Safety:
 *  - disabled unless app/config.php has a non-empty 'setup_token';
 *  - the token must be typed into the form (POST, compared with hash_equals);
 *  - accounts are created only when the users table is empty;
 *  - after setup: set 'setup_token' => '' and delete this file from the server.
 */
declare(strict_types=1);
require __DIR__ . '/app/bootstrap.php';

no_store();
$token = (string) ($config['setup_token'] ?? '');
if ($token === '' || strlen($token) < 24) {
    http_response_code(404);
    require __DIR__ . '/404.php';
    exit;
}

$messages = [];
$errors = [];
$usernamePattern = '/^[a-z0-9._-]{3,40}$/';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (!hash_equals($token, (string) ($_POST['setup_token'] ?? ''))) {
        http_response_code(403);
        $errors[] = 'Wrong setup token.';
    } elseif (!$db->available()) {
        http_response_code(503);
        $errors[] = 'Cannot connect to the database. Check the db settings in app/config.php.';
    } else {
        $pdo = $db->pdo();
        $schema = file_get_contents(APP_ROOT . '/sql/schema.' . ($db->driver() === 'sqlite' ? 'sqlite' : 'mysql') . '.sql');
        // Remove "--" comment lines, then run each statement separately.
        $schema = preg_replace('/^--.*$/m', '', (string) $schema) ?? '';
        foreach (explode(';', $schema) as $statement) {
            if (trim($statement) !== '') {
                $pdo->exec($statement);
            }
        }
        $messages[] = 'Tables are ready.';

        if (Auth::countUsers($pdo) > 0) {
            $errors[] = 'Accounts already exist. Nothing was changed. To reset, delete the rows of the "users" table in phpMyAdmin and run setup again.';
        } else {
            $accounts = [
                'owner' => [(string) ($_POST['owner_username'] ?? ''), (string) ($_POST['owner_password'] ?? '')],
                'reviewer' => [(string) ($_POST['reviewer_username'] ?? ''), (string) ($_POST['reviewer_password'] ?? '')],
            ];
            foreach ($accounts as $role => [$name, $password]) {
                if (!preg_match($usernamePattern, $name)) {
                    $errors[] = "The $role username must be 3–40 characters: a–z, 0–9, dot, dash or underscore.";
                }
                if (strlen($password) < 12) {
                    $errors[] = "The $role password must be at least 12 characters long.";
                }
            }
            if ($accounts['owner'][0] === $accounts['reviewer'][0]) {
                $errors[] = 'The two usernames must be different.';
            }
            if ($errors === []) {
                foreach ($accounts as $role => [$name, $password]) {
                    Auth::createUser($pdo, $name, $password, $role);
                }
                $messages[] = 'Accounts created. Now set setup_token to an empty string in app/config.php and delete setup.php from the server.';
            }
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex">
    <title>Setup — Talgatbek Abilkhaiyr</title>
    <link rel="stylesheet" href="/assets/css/main.css?v=1">
</head>
<body>
<main id="main" class="container">
    <h1>Website setup</h1>
<?php foreach ($messages as $message): ?>
    <p class="notice notice-success" role="status"><?= View::e($message) ?></p>
<?php endforeach; ?>
<?php foreach ($errors as $error): ?>
    <p class="notice notice-error" role="alert"><?= View::e($error) ?></p>
<?php endforeach; ?>
    <form class="form form-narrow" method="post" action="/setup.php" autocomplete="off">
        <div class="field">
            <label for="setup_token">Setup token (from app/config.php)</label>
            <input id="setup_token" name="setup_token" type="password" required>
        </div>
        <fieldset class="field">
            <legend>Owner account (you)</legend>
            <label for="owner_username">Username</label>
            <input id="owner_username" name="owner_username" type="text" required pattern="[a-z0-9._\-]{3,40}">
            <label for="owner_password">Password (12+ characters)</label>
            <input id="owner_password" name="owner_password" type="password" minlength="12" required autocomplete="new-password">
        </fieldset>
        <fieldset class="field">
            <legend>Reviewer account (for the teacher, goes into 04_Demo.txt)</legend>
            <label for="reviewer_username">Username</label>
            <input id="reviewer_username" name="reviewer_username" type="text" required pattern="[a-z0-9._\-]{3,40}">
            <label for="reviewer_password">Password (12+ characters, not used anywhere else)</label>
            <input id="reviewer_password" name="reviewer_password" type="password" minlength="12" required autocomplete="new-password">
        </fieldset>
        <p><button class="button" type="submit">Create tables and accounts</button></p>
    </form>
</main>
</body>
</html>
