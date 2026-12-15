<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Add card | Xmas Budget Calculator</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/favicon.png">
</head>
<body class="budget-page">
    <main class="budget-dashboard budget-management card-add-page">
        <h1 class="budget-title">Add a card</h1>

        <section class="budget-form-section" aria-labelledby="card-form-title">
            <h2 id="card-form-title">Card details</h2>
            <div class="budget-category-form">
                <label for="cardholder">Name on card</label>
                <input id="cardholder" type="text" autocomplete="off">

                <label for="card-number">Card number</label>
                <input id="card-number" type="text" inputmode="numeric" autocomplete="off">

                <label for="expiry">Expiry date</label>
                <input id="expiry" type="month" autocomplete="off">

                <label for="security-code">Security code</label>
                <input id="security-code" type="password" inputmode="numeric" autocomplete="off">

                <p class="card-prototype-message">This is a prototype and cannot conntect to your bank account</p>
                <button type="button">Add card</button>
            </div>
        </section>
    </main>

    <?php include 'scripts/nav.php'; ?>
</body>
</html>
