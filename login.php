<?php
session_start();

if (isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
} 
$message = '';
$loginSubmitted = $_SERVER['REQUEST_METHOD'] === 'POST';

if ($loginSubmitted){
    $email = trim($_POST['email'] ?? '');
    $password = $_POST['pword'] ?? '';

    try {
        require __DIR__ . "/scripts/db-conn.php";
        $sql = "SELECT id, email, name, `pword-hash`
                FROM `users`
                WHERE email = :email";
        $statement = $conn->prepare($sql);
        $statement->bindParam(':email', $email);
        $statement->execute();

        $users = $statement->fetch(PDO::FETCH_ASSOC);

        if ($users && password_verify($password, $users['pword-hash'])) {
            $_SESSION['user_id'] = $users['id'];
            $_SESSION['email'] = $users['email'];
            $_SESSION['name'] = $users['name'];

            header('Location: index.php');
            exit();
        } elseif ($users) {
            $message = 'Incorrect password';
        } else {
            $message = 'Invalid username or password';
        }
    } catch (PDOException $exception) {
        error_log('Login database error: ' . $exception->getMessage());
        $message = 'Login is temporarily unavailable. Please try again later.';
    }
}
?>


<html lang="en">
<!-- Page metadata and stylesheet -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Calculator - Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <!-- Decorative login background -->
    <img class="login-background" src="images/background-login.png" alt="christmas background" onerror="this.style.display='none'">

    <!-- Login form and account actions -->
    <main class="login-content">
        <h1>User Login</h1>

        <form class="login-form" method="POST">
            <!-- User credentials and validation feedback -->
            <div class="login-field">
                <label for="email">Enter Email</label>
                <input id="email" name="email" type="email" autocomplete="email">
            </div>

            <div class="login-field">
                <label for="pword">Password</label>
                <input id="pword" name="pword" type="password" autocomplete="current-password">
                <?php if ($loginSubmitted && $message !== ''): ?>
                    <p class="login-message" role="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
                <?php endif; ?>
            </div>

            <!-- Password recovery and sign-up links -->
            <a class="forgot-link" href="#">Forgot Password?</a>

            <p class="signup-prompt">Don't have an account? <a href="sign-up.php">Create one</a></p>

            <!-- Submit login credentials -->
            <button class="login-button" type="submit">Login</button>
        </form>
    </main>

    <!-- Optional decorative foreground image -->
    <img class="login-bottom-image" src="" alt="" onerror="this.style.display='none'">

    <!-- Shared mobile navigation -->
    <?php include 'scripts/nav.php'; ?>
</body>
</html>