<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require __DIR__ . '/scripts/budget-data.php';

$categories = [];
$totalBudget = 0.0;
$totalSpent = 0;
$budgetError = '';
$chartColors = ['#ceac5c', '#9eae8f', '#bd3634', '#7e121d', '#034f1b', '#4b8f9b', '#8d6e9f'];

try {
    require __DIR__ . '/scripts/db-conn.php';
    $categories = fetchBudgetCategories($conn, (int) $_SESSION['user_id']);
    $totalBudget = array_sum(array_column($categories, 'amount'));
    $totalSpent = array_sum(array_column($categories, 'spent'));
} catch (PDOException | UnexpectedValueException $exception) {
    error_log('Dashboard budget error: ' . $exception->getMessage());
    $budgetError = 'Your budget is temporarily unavailable. Please try again later.';
}

$chartSegments = [];
$chartLegend = [];
$runningPercentage = 0.0;
foreach ($categories as $index => $category) {
    $percentage = $totalBudget > 0 ? ($category['amount'] / $totalBudget) * 100 : 0;
    $start = $runningPercentage;
    $runningPercentage += $percentage;
    $end = $index === array_key_last($categories) && $totalBudget > 0
        ? 100
        : $runningPercentage;
    $color = $chartColors[$index % count($chartColors)];

    $chartSegments[] = $color . ' ' . number_format($start, 4, '.', '') . '% ' . number_format($end, 4, '.', '') . '%';
    $chartLegend[] = [
        'name' => $category['name'],
        'amount' => $category['amount'],
        'spent' => $category['spent'],
        'percentage' => $percentage,
        'color' => $color,
    ];
}
$chartStyle = $chartSegments
    ? 'background: conic-gradient(from -90deg, ' . implode(', ', $chartSegments) . ');'
    : '';
?>

<!DOCTYPE html>
<html lang="en">
<!-- Page metadata and stylesheet -->
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Dashboard</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/favicon.png">
</head>
<body class="dashboard-page">
    <!-- Dashboard content -->
    <main class="dashboard">
        <h1 class="dashboard-title">Dashboard</h1>

        <!-- Saved payment cards -->
        <section class="cards-section">
            <h2>My cards</h2>
            <div class="cards-row">
                <article class="credit-card" aria-label="Credit card">
                    <p class="card-type">CREDIT CARD</p>
                    <div class="chip"></div>
                    <p class="card-number">1111&nbsp;&nbsp;2222&nbsp;&nbsp;3333&nbsp;&nbsp;4444</p>
                    <div class="card-meta">
                        <span>1234</span>
                        <span>VALID<br>THRU&nbsp;&nbsp;01/28</span>
                    </div>
                    <p class="cardholder">FIRSTNAME LASTNAME</p>
                </article>

                <a class="add-card" href="add-card.php" aria-label="Add a new card">
                    <span class="plus">+</span>
                    <span>Add card</span>
                </a>
            </div>
        </section>

        <!-- Budget chart, category legend, and total allocation -->
        <section class="budget-section">
            <div class="budget-visual">
                <?php if ($budgetError !== ''): ?>
                    <div class="pie-chart pie-chart-empty" role="img" aria-label="Budget breakdown unavailable"></div>
                <?php elseif ($categories && $totalBudget > 0): ?>
                    <div
                        class="pie-chart"
                        style="<?= htmlspecialchars($chartStyle, ENT_QUOTES, 'UTF-8') ?>"
                        role="img"
                        aria-label="Budget allocation breakdown across <?= count($categories) ?> categories"
                    ></div>
                <?php else: ?>
                    <div class="pie-chart pie-chart-empty" role="img" aria-label="No budget categories added"></div>
                <?php endif; ?>
            </div>
            <div class="budget-copy">
                <h2>Budget</h2>
                <?php if ($budgetError === ''): ?>
                    <p class="income">£<?= number_format($totalBudget, 2) ?></p>
                    <p class="income-spent">Spent £<?= number_format($totalSpent) ?></p>
                <?php else: ?>
                    <p class="income">Unavailable</p>
                <?php endif; ?>
                <a class="manage-budget-link" href="create-budget.php">Add category</a>
            </div>
            <?php if ($budgetError !== ''): ?>
                <p class="budget-message" role="alert"><?= htmlspecialchars($budgetError, ENT_QUOTES, 'UTF-8') ?></p>
            <?php elseif ($chartLegend): ?>
                <ul class="budget-legend" aria-label="Budget categories">
                    <?php foreach ($chartLegend as $category): ?>
                        <li>
                            <span class="legend-swatch" style="background: <?= htmlspecialchars($category['color'], ENT_QUOTES, 'UTF-8') ?>"></span>
                            <span><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <strong><?= number_format($category['percentage'], 1) ?>%</strong>
                            <small>£<?= number_format($category['amount'], 2) ?></small>
                            <small>Spent £<?= number_format($category['spent']) ?></small>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="budget-empty">No categories yet. Add your first budget category to see it here.</p>
            <?php endif; ?>
        </section>

        <!-- Savings account balance and jar -->
        <section class="saving-section">
            <h2>Savings account</h2>
            <div class="saving-card">
                <strong>£1000</strong>
                <div class="savings-jar" aria-label="Savings jar">
                    <span class="jar-lid"></span>
                    <span class="jar-body">SAVINGS</span>
                    <span class="coin coin-one"></span>
                    <span class="coin coin-two"></span>
                    <span class="coin coin-three"></span>
                </div>
            </div>
        </section>

        <!-- Send money form -->
        <section class="send-section">
            <h2>Send money</h2>
            <form class="send-form">
                <label for="amount">Enter the amount</label>
                <input id="amount" name="amount" type="text" inputmode="decimal" value="£00.00">
            </form>
        </section>

        <!-- Credits -->
        <section class="credits-section">
            <h2> Designed & Developed by group 6: </h2>
            <p><a href="https://haydenp.co.uk/" target="_blank"> Hayden Prewett </a></p>
            <p><a href="https://www.linkedin.com/in/andrii-volovelskyi-0203a1329" target="_blank"> Andrii Volovelskyi </a></p>
            <p><a href="https://www.linkedin.com/in/mohammad-bayat-157561449/" target="_blank"> Mohammad Bayat </a></p>
            <p><a href="https://www.linkedin.com/in/otto-carimbo-06a052444/" target="_blank"> Otto Carimbo </a></p>
        </section>
    </main>

    <!-- Shared site navigation -->
    <?php include 'scripts/nav.php'; ?>
</body>
</html>
