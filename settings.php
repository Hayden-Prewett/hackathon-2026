<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

if (!isset($_SESSION['settings_csrf_token'])) {
    $_SESSION['settings_csrf_token'] = bin2hex(random_bytes(32));
}

$message = '';
$messageType = '';
$account = null;

try {
    require __DIR__ . '/scripts/db-conn.php';
    $statement = $conn->prepare(
        'SELECT name, email, `pword-hash` FROM `users` WHERE id = :id'
    );
    $statement->execute(['id' => $_SESSION['user_id']]);
    $account = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$account) {
        $_SESSION = [];
        session_destroy();
        header('Location: login.php');
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $action = $_POST['action'] ?? '';
        $csrfToken = $_POST['csrf_token'] ?? '';
        $currentPassword = $_POST['current_password'] ?? '';

        if (!is_string($csrfToken) || !hash_equals($_SESSION['settings_csrf_token'], $csrfToken)) {
            $message = 'Your session expired. Refresh the page and try again.';
        } elseif (!is_string($currentPassword) || $currentPassword === '' ||
            !password_verify($currentPassword, $account['pword-hash'])) {
            $message = 'Enter your current password to confirm this change.';
        } elseif ($action === 'name') {
            $newName = $_POST['name'] ?? '';
            $newName = is_string($newName) ? trim($newName) : '';

            if ($newName === '') {
                $message = 'Name cannot be empty.';
            } else {
                $statement = $conn->prepare('UPDATE `users` SET name = :name WHERE id = :id');
                $statement->execute(['name' => $newName, 'id' => $_SESSION['user_id']]);
                $_SESSION['name'] = $newName;
                $account['name'] = $newName;
                $message = 'Your name has been updated.';
                $messageType = 'success';
            }
        } elseif ($action === 'email') {
            $newEmail = $_POST['email'] ?? '';
            $newEmail = is_string($newEmail) ? trim($newEmail) : '';

            if (!filter_var($newEmail, FILTER_VALIDATE_EMAIL)) {
                $message = 'Enter a valid email address.';
            } else {
                $statement = $conn->prepare(
                    'SELECT id FROM `users` WHERE email = :email AND id <> :id'
                );
                $statement->execute([
                    'email' => $newEmail,
                    'id' => $_SESSION['user_id'],
                ]);

                if ($statement->fetch(PDO::FETCH_ASSOC)) {
                    $message = 'An account with that email already exists.';
                } else {
                    $statement = $conn->prepare('UPDATE `users` SET email = :email WHERE id = :id');
                    $statement->execute(['email' => $newEmail, 'id' => $_SESSION['user_id']]);
                    $_SESSION['email'] = $newEmail;
                    $account['email'] = $newEmail;
                    $message = 'Your email has been updated.';
                    $messageType = 'success';
                }
            }
        } elseif ($action === 'password') {
            $newPassword = $_POST['new_password'] ?? '';
            $confirmPassword = $_POST['confirm_password'] ?? '';
            $newPassword = is_string($newPassword) ? $newPassword : '';
            $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

            if ($newPassword === '' || $confirmPassword === '') {
                $message = 'Fill out both password fields.';
            } elseif ($newPassword !== $confirmPassword) {
                $message = 'The new passwords do not match.';
            } else {
                $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
                $statement = $conn->prepare(
                    'UPDATE `users` SET `pword-hash` = :password_hash WHERE id = :id'
                );
                $statement->execute([
                    'password_hash' => $passwordHash,
                    'id' => $_SESSION['user_id'],
                ]);
                $account['pword-hash'] = $passwordHash;
                $message = 'Your password has been updated.';
                $messageType = 'success';
            }
        } else {
            $message = 'Choose a valid setting to update.';
        }
    }
} catch (PDOException $exception) {
    error_log('Settings database error: ' . $exception->getMessage());
    $message = 'Settings are temporarily unavailable. Please try again later.';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profile Settings</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/favicon.png">
</head>
<body class="settings-page">
    <main class="settings-content">
        <h1>Profile settings</h1>

        <?php if ($message !== ''): ?>
            <p class="settings-message<?= $messageType === 'success' ? ' is-success' : '' ?>" role="status">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <?php if ($account): ?>
            <section class="settings-section" aria-labelledby="name-settings-title">
                <span class="material-symbols-rounded settings-icon" aria-hidden="true">person</span>
                <form class="settings-form" method="POST">
                    <h2 id="name-settings-title">User name</h2>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="name">
                    <label class="visually-hidden" for="settings-name">User name</label>
                    <input id="settings-name" name="name" type="text" autocomplete="name" value="<?= htmlspecialchars($account['name'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <label class="visually-hidden" for="name-current-password">Current password</label>
                    <input id="name-current-password" name="current_password" type="password" placeholder="Password for verification" autocomplete="current-password" required>
                    <button type="submit">Change name</button>
                </form>
            </section>

            <section class="settings-section" aria-labelledby="password-settings-title">
                <span class="material-symbols-rounded settings-icon" aria-hidden="true">lock</span>
                <form class="settings-form" method="POST">
                    <h2 id="password-settings-title">Password</h2>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="password">
                    <label class="visually-hidden" for="new-password">New password</label>
                    <input id="new-password" name="new_password" type="password" placeholder="New password" autocomplete="new-password" required>
                    <label class="visually-hidden" for="confirm-password">Confirm new password</label>
                    <input id="confirm-password" name="confirm_password" type="password" placeholder="Confirm new password" autocomplete="new-password" required>
                    <label class="visually-hidden" for="password-current-password">Current password</label>
                    <input id="password-current-password" name="current_password" type="password" placeholder="Current password" autocomplete="current-password" required>
                    <button type="submit">Change password</button>
                </form>
            </section>

            <section class="settings-section" aria-labelledby="email-settings-title">
                <span class="material-symbols-rounded settings-icon" aria-hidden="true">mail</span>
                <form class="settings-form" method="POST">
                    <h2 id="email-settings-title">Email address</h2>
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['settings_csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="email">
                    <label class="visually-hidden" for="settings-email">Email address</label>
                    <input id="settings-email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?>" required>
                    <label class="visually-hidden" for="email-current-password">Current password</label>
                    <input id="email-current-password" name="current_password" type="password" placeholder="Password for verification" autocomplete="current-password" required>
                    <button type="submit">Change email</button>
                </form>
            </section>
        <?php endif; ?>
    </main>

    <?php include 'scripts/nav.php'; ?>
</body>
</html>
