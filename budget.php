<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

$totalBudget = 1970.00;
$spending = [
    ['name' => 'Transfers', 'amount' => 100.00, 'icon' => 'swap_horiz'],
    ['name' => 'Transport', 'amount' => 100.00, 'icon' => 'directions_bus'],
    ['name' => 'Groceries', 'amount' => 50.00, 'icon' => 'shopping_basket'],
    ['name' => 'Eating out', 'amount' => 160.00, 'icon' => 'restaurant'],
    ['name' => 'Shopping', 'amount' => 100.00, 'icon' => 'shopping_bag'],
];
$amountSpent = array_sum(array_column($spending, 'amount'));
$largestCategorySpend = max(array_column($spending, 'amount'));
$amountRemaining = max(0, $totalBudget - $amountSpent);
$spentPercentage = $totalBudget > 0
    ? min(100, ($amountSpent / $totalBudget) * 100)
    : 0;
$spentAngle = number_format($spentPercentage * 3.6, 2, '.', '');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Budget | Xmas Budget Calculator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="budget-page">
    <main class="budget-dashboard">
        <h1 class="budget-title">My budget</h1>

        <section class="budget-overview" aria-labelledby="spending-title">
            <div
                class="budget-ring"
                style="--spent-angle: <?= $spentAngle ?>deg"
                role="img"
                aria-label="£<?= number_format($amountSpent, 2) ?> spent out of a £<?= number_format($totalBudget, 2) ?> total budget, <?= number_format($spentPercentage, 0) ?> percent used"
            >
                <div class="budget-ring-center">
                    <strong>£<?= number_format($amountRemaining, 2) ?></strong>
                    <span>left of £<?= number_format($totalBudget, 2) ?></span>
                </div>
            </div>

            <div class="budget-spending">
                <div class="budget-spending-heading">
                    <h2 id="spending-title">Spending</h2>
                    <strong>£<?= number_format($amountSpent, 2) ?></strong>
                </div>
                <p><?= number_format($spentPercentage, 0) ?>% of your budget used</p>
                <div
                    class="budget-progress"
                    role="progressbar"
                    aria-label="Budget spent"
                    aria-valuemin="0"
                    aria-valuemax="100"
                    aria-valuenow="<?= number_format($spentPercentage, 0) ?>"
                >
                    <span style="width: <?= number_format($spentPercentage, 2, '.', '') ?>%"></span>
                </div>
            </div>
        </section>

        <section class="spending-categories" aria-labelledby="categories-title">
            <h2 id="categories-title">Spending by category</h2>
            <ul>
                <?php foreach ($spending as $category): ?>
                    <?php
                    $categoryShare = $largestCategorySpend > 0
                        ? ($category['amount'] / $largestCategorySpend) * 100
                        : 0;
                    $categoryAmount = number_format($category['amount'], 2, '.', '');
                    ?>
                    <li
                        class="spending-category"
                        style="--category-share: <?= number_format($categoryShare, 2, '.', '') ?>%"
                    >
                        <span class="category-icon material-symbols-rounded" aria-hidden="true"><?= htmlspecialchars($category['icon'], ENT_QUOTES, 'UTF-8') ?></span>
                        <span class="category-name"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></span>
                        <strong class="category-amount">£<?= number_format($category['amount'], 2) ?></strong>
                        <span
                            class="category-meter"
                            role="progressbar"
                            aria-label="<?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?> spending compared with the highest category"
                            aria-valuemin="0"
                            aria-valuemax="<?= number_format($largestCategorySpend, 2, '.', '') ?>"
                            aria-valuenow="<?= $categoryAmount ?>"
                        ><span></span></span>
                    </li>
                <?php endforeach; ?>
            </ul>
        </section>
    </main>

    <?php include 'scripts/nav.php'; ?>
</body>
</html>