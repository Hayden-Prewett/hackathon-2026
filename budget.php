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
$spentPercentage = 0.0;
$spentAngle = '0.00';
$remainingBudget = 0;
$budgetError = '';

try {
    require __DIR__ . '/scripts/db-conn.php';
    $categories = fetchBudgetCategories($conn, (int) $_SESSION['user_id']);
    $totalBudget = array_sum(array_column($categories, 'amount'));
    $totalSpent = array_sum(array_column($categories, 'spent'));
    $remainingBudget = max(0, $totalBudget - $totalSpent);
    $spentPercentage = $totalBudget > 0 ? ($totalSpent / $totalBudget) * 100 : 0;
    $spentAngle = number_format(min(100, $spentPercentage) * 3.6, 2, '.', '');
} catch (PDOException | UnexpectedValueException $exception) {
    error_log('Budget page database error: ' . $exception->getMessage());
    $budgetError = 'Your budget is temporarily unavailable. Please try again later.';
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Budget | Xmas Budget Calculator</title>
    <link rel="stylesheet" href="style.css">
    <link rel="icon" href="images/favicon.png">
</head>
<body class="budget-page">
    <main class="budget-dashboard">
        <h1 class="budget-title">My budget</h1>
        <p class="budget-add-action">
            <a class="budget-action-link" href="create-budget.php">Edit Budget</a>
        </p>

        <?php if ($budgetError !== ''): ?>
            <p class="budget-message" role="alert"><?= htmlspecialchars($budgetError, ENT_QUOTES, 'UTF-8') ?></p>
        <?php else: ?>
        <section class="budget-overview" aria-labelledby="spending-title">
            <div
                class="budget-ring"
                style="--spent-angle: <?= $spentAngle ?>deg"
                role="img"
                aria-label="£<?= number_format($totalSpent) ?> spent of £<?= number_format($totalBudget) ?> allocated"
            >
                <div class="budget-ring-center">
                    <strong>£<?= number_format($totalSpent) ?></strong>
                    <span>spent of £<?= number_format($totalBudget) ?></span>
                </div>
            </div>

            <div class="budget-spending">
                <div class="budget-spending-heading">
                    <h2 id="spending-title">Spent</h2>
                    <strong><?= count($categories) ?> <?= count($categories) === 1 ? 'category' : 'categories' ?></strong>
                </div>
                <p>£<?= number_format($remainingBudget) ?> remaining of £<?= number_format($totalBudget) ?> assigned<?= $spentPercentage > 100 ? ' (over budget)' : '' ?>.</p>
                <div
                    class="budget-progress"
                    role="progressbar"
                    aria-label="Budget spent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="<?= number_format(min(100, $spentPercentage), 0) ?>"
                ><span style="width: <?= number_format(min(100, $spentPercentage), 2, '.', '') ?>%"></span></div>
            </div>
        </section>

        <?php if ($categories): ?>
            <section class="spending-categories" aria-labelledby="categories-title">
                <h2 id="categories-title">Budget categories</h2>
                <ul>
                    <?php foreach ($categories as $category): ?>
                        <?php
                        $categoryShare = $category['amount'] > 0
                            ? min(100, ($category['spent'] / $category['amount']) * 100)
                            : 0;
                        ?>
                        <li
                            class="spending-category"
                            style="--category-share: <?= number_format($categoryShare, 2, '.', '') ?>%"
                        >
                            <span class="category-icon material-symbols-rounded" aria-hidden="true">account_balance_wallet</span>
                            <span class="category-name"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="category-amounts">
                                <strong>Spent £<?= number_format($category['spent']) ?></strong>
                                <span>of £<?= number_format($category['amount']) ?></span>
                            </span>
                            <span
                                class="category-meter"
                                role="progressbar"
                                aria-label="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?> budget spent"
                                aria-valuemin="0"
                                aria-valuemax="100"
                                aria-valuenow="<?= number_format($categoryShare, 0) ?>"
                            ><span></span></span>
                            <?php if ($category['spent'] > $category['amount']): ?>
                                <span class="category-over-budget">Over budget by £<?= number_format($category['spent'] - $category['amount']) ?></span>
                            <?php endif; ?>
                        </li>
                    <?php endforeach; ?>
                </ul>
            </section>
        <?php else: ?>
            <p class="budget-empty">You have not added any categories yet. Add categories and their amounts to start your budget.</p>
        <?php endif; ?>

        <section class="transaction-history" aria-labelledby="transaction-history-title">
            <h2 id="transaction-history-title">Transaction history</h2>
            <p class="transaction-disclaimer">Example data only — these transactions are illustrative and are not linked to your account.</p>
            <ul class="transaction-history-list">
                <li class="transaction-entry">
                    <span class="transaction-icon material-symbols-rounded" aria-hidden="true">redeem</span>
                    <span class="transaction-description">
                        <strong class="transaction-name">Winter Market</strong>
                        <span class="transaction-details">Gifts · 12 Dec 2026</span>
                    </span>
                    <strong class="transaction-amount">−£24.50</strong>
                </li>
                <li class="transaction-entry">
                    <span class="transaction-icon material-symbols-rounded" aria-hidden="true">restaurant</span>
                    <span class="transaction-description">
                        <strong class="transaction-name">The Holly Cafe</strong>
                        <span class="transaction-details">Food · 10 Dec 2026</span>
                    </span>
                    <strong class="transaction-amount">−£16.80</strong>
                </li>
                <li class="transaction-entry">
                    <span class="transaction-icon material-symbols-rounded" aria-hidden="true">checkroom</span>
                    <span class="transaction-description">
                        <strong class="transaction-name">Festive Outfitters</strong>
                        <span class="transaction-details">Clothing · 8 Dec 2026</span>
                    </span>
                    <strong class="transaction-amount">−£39.99</strong>
                </li>
            </ul>
        </section>
        <?php endif; ?>
    </main>

    <?php include 'scripts/nav.php'; ?>
</body>
</html>
