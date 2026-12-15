<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$message = '';
$signupSubmitted = $_SERVER['REQUEST_METHOD'] === 'POST';
$name = '';
$email = '';

if ($signupSubmitted) {
    $nameValue = $_POST['name'] ?? '';
    $emailValue = $_POST['email'] ?? '';
    $password = $_POST['pword'] ?? '';
    $confirmPassword = $_POST['confirm-pword'] ?? '';
    $name = is_string($nameValue) ? trim($nameValue) : '';
    $email = is_string($emailValue) ? trim($emailValue) : '';
    $password = is_string($password) ? $password : '';
    $confirmPassword = is_string($confirmPassword) ? $confirmPassword : '';

    if ($name === '' || $email === '' || $password === '' || $confirmPassword === '') {
        $message = 'Please fill out every field.';
    } elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $message = 'Please enter a valid email address.';
    } elseif ($password !== $confirmPassword) {
        $message = 'Passwords do not match.';
    } else {
        try {
            require __DIR__ . '/scripts/db-conn.php';

            $statement = $conn->prepare('SELECT id FROM `users` WHERE email = :email');
            $statement->execute(['email' => $email]);

            if ($statement->fetch(PDO::FETCH_ASSOC)) {
                $message = 'An account with that email already exists.';
            } else {
                $passwordHash = password_hash($password, PASSWORD_DEFAULT);
                $statement = $conn->prepare(
                    'INSERT INTO `users` (name, email, `pword-hash`)
                    VALUES (:name, :email, :password_hash)'
                );
                $statement->execute([
                    'name' => $name,
                    'email' => $email,
                    'password_hash' => $passwordHash,
                ]);

                $_SESSION['user_id'] = $conn->lastInsertId();
                $_SESSION['email'] = $email;
                $_SESSION['name'] = $name;

                header('Location: index.php');
                exit();
            }
        } catch (PDOException $exception) {
            error_log('Sign-up database error: ' . $exception->getMessage());
            $message = 'Account creation is temporarily unavailable. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Calculator - Sign Up</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/favicon.png">
</head>
<body class="login-page signup-page">
    <img class="login-background" src="images/background-login.png" alt="Christmas background" onerror="this.style.display='none'">

    <main class="login-content">
        <h1>Create Account</h1>

        <form class="login-form" method="POST">
            <div class="login-field">
                <label for="name">Name</label>
                <input id="name" name="name" type="text" autocomplete="name" value="<?= htmlspecialchars($name, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="login-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" autocomplete="email" value="<?= htmlspecialchars($email, ENT_QUOTES, 'UTF-8') ?>" required>
            </div>

            <div class="login-field">
                <label for="pword">Password</label>
                <input id="pword" name="pword" type="password" autocomplete="new-password" required>
            </div>

            <div class="login-field">
                <label for="confirm-pword">Confirm password</label>
                <input id="confirm-pword" name="confirm-pword" type="password" autocomplete="new-password" required>
                <?php if ($signupSubmitted && $message !== ''): ?>
                    <p class="login-message" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <p class="signup-prompt">Already have an account? <a href="login.php">Sign in</a></p>
            <button class="login-button" type="submit">Sign Up</button>
        </form>
    </main>
</body>
</html>
