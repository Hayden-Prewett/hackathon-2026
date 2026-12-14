<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Calculator - Login</title>
    <link rel="stylesheet" href="style.css">
</head>

<body class="login-page">
    <img class="login-background" src="images/background-login.png" alt="christmas background" onerror="this.style.display='none'">

    <main class="login-content">
        <h1>User Login</h1>

        <form class="login-form" method="POST">
            <div class="login-field">
                <label for="email">Enter Email</label>
                <input id="email" name="email" type="email" autocomplete="email">
            </div>

            <div class="login-field">
                <label for="pword">Password</label>
                <input id="pword" name="password" type="password" autocomplete="current-password">
            </div>

            <a class="forgot-link" href="#">Forgot Password?</a>

            <p class="signup-prompt">Don't have account ? <a href="sign-up.php">create one</a></p>

            <button class="login-button" type="submit">Login</button>
        </form>
    </main>

    <img class="login-bottom-image" src="" alt="" onerror="this.style.display='none'">
</body>
</html>