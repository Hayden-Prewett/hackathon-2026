<?php
session_start();
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php');
    exit();
}

require __DIR__ . '/scripts/budget-data.php';

if (!isset($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$userId = (int) $_SESSION['user_id'];
$message = '';
$messageType = '';
$categoryInput = '';
$amountInput = '';
$categories = [];
$loadError = false;

try {
    require __DIR__ . '/scripts/db-conn.php';

    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $submittedToken = $_POST['csrf_token'] ?? '';
        if (!is_string($submittedToken) || !hash_equals($_SESSION['csrf_token'], $submittedToken)) {
            $message = 'Your session expired. Please try again.';
        } elseif (($_POST['action'] ?? '') === 'delete') {
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            if ($categoryId === false || $categoryId === null || $categoryId < 1) {
                $message = 'Choose a valid category to remove.';
            } else {
                $statement = $conn->prepare('DELETE FROM `budgets` WHERE id = :id AND userid = :user_id');
                $statement->execute(['id' => $categoryId, 'user_id' => $userId]);
                if ($statement->rowCount() === 0) {
                    $message = 'That category could not be found.';
                } else {
                    $message = 'Category removed.';
                    $messageType = 'success';
                }
            }
        } elseif (($_POST['action'] ?? '') === 'set_spent') {
            $categoryId = filter_var($_POST['category_id'] ?? null, FILTER_VALIDATE_INT);
            $spentInput = $_POST['spent'] ?? '';
            $spentInput = is_string($spentInput) ? trim($spentInput) : '';

            if ($categoryId === false || $categoryId === null || $categoryId < 1) {
                $message = 'Choose a valid category.';
            } elseif (preg_match('/^\d{1,10}$/', $spentInput) !== 1 || (int) $spentInput > 2147483647) {
                $message = 'Enter a whole amount spent between 0 and 2,147,483,647.';
            } else {
                $statement = $conn->prepare(
                    'UPDATE `budgets` SET spent = :spent WHERE id = :id AND userid = :user_id'
                );
                $statement->bindValue(':spent', (int) $spentInput, PDO::PARAM_INT);
                $statement->bindValue(':id', $categoryId, PDO::PARAM_INT);
                $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
                $statement->execute();

                if ($statement->rowCount() === 0) {
                    $check = $conn->prepare('SELECT id FROM `budgets` WHERE id = :id AND userid = :user_id');
                    $check->execute(['id' => $categoryId, 'user_id' => $userId]);
                    if (!$check->fetch(PDO::FETCH_ASSOC)) {
                        $message = 'That category could not be found.';
                    } else {
                        $message = 'Amount spent saved.';
                        $messageType = 'success';
                    }
                } else {
                    $message = 'Amount spent saved.';
                    $messageType = 'success';
                }
            }
        } elseif (($_POST['action'] ?? '') === 'save') {
            $categoryValue = $_POST['category'] ?? '';
            $amountValue = $_POST['amount'] ?? '';
            $categoryInput = is_string($categoryValue) ? trim($categoryValue) : '';
            $amountInput = is_string($amountValue) ? trim($amountValue) : '';

            if ($categoryInput === '' || preg_match('/^.{1,255}$/us', $categoryInput) !== 1) {
                $message = 'Enter a category name between 1 and 255 characters.';
            } elseif (preg_match('/^\d{1,10}$/', $amountInput) !== 1 || (int) $amountInput > 2147483647) {
                $message = 'Enter a whole amount between 0 and 2,147,483,647.';
            } else {
                $amount = (int) $amountInput;
                $statement = $conn->prepare(
                    'SELECT id FROM `budgets`
                    WHERE userid = :user_id AND category = :category
                    LIMIT 1'
                );
                $statement->execute(['user_id' => $userId, 'category' => $categoryInput]);
                $existingCategory = $statement->fetch(PDO::FETCH_ASSOC);

                if ($existingCategory) {
                    $statement = $conn->prepare(
                        'UPDATE `budgets` SET amount = :amount WHERE id = :id AND userid = :user_id'
                    );
                    $statement->bindValue(':amount', $amount, PDO::PARAM_INT);
                    $statement->bindValue(':id', (int) $existingCategory['id'], PDO::PARAM_INT);
                    $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
                    $statement->execute();
                    $message = 'Category amount updated.';
                } else {
                    $statement = $conn->prepare(
                        'INSERT INTO `budgets` (userid, category, amount, spent)
                        VALUES (:user_id, :category, :amount, 0)'
                    );
                    $statement->bindValue(':user_id', $userId, PDO::PARAM_INT);
                    $statement->bindValue(':category', $categoryInput, PDO::PARAM_STR);
                    $statement->bindValue(':amount', $amount, PDO::PARAM_INT);
                    $statement->execute();
                    $message = 'Category added to your budget.';
                }
                $messageType = 'success';
                $categoryInput = '';
                $amountInput = '';
            }
        } else {
            $message = 'Choose a valid budget action.';
        }
    }

    $categories = fetchBudgetCategories($conn, $userId);
} catch (PDOException | UnexpectedValueException $exception) {
    error_log('Budget management database error: ' . $exception->getMessage());
    $message = 'Your budget could not be updated or loaded. Please try again later.';
    $messageType = '';
    $loadError = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Budget | Xmas Budget Calculator</title>
    <link rel="stylesheet" href="style.css">
</head>
<body class="budget-page">
    <main class="budget-dashboard budget-management">
        <h1 class="budget-title">Manage budget</h1>

        <?php if ($message !== ''): ?>
            <p class="budget-message<?= $messageType === 'success' ? ' is-success' : '' ?>" role="status">
                <?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?>
            </p>
        <?php endif; ?>

        <section class="budget-form-section" aria-labelledby="budget-form-title">
            <h2 id="budget-form-title">Add a category</h2>
            <p>Add a new category, or enter an existing category name to update its assigned amount.</p>
            <form class="budget-category-form" method="POST">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="save">
                <label for="category">Category name</label>
                <input
                    id="category"
                    name="category"
                    type="text"
                    maxlength="255"
                    value="<?= htmlspecialchars($categoryInput, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
                <label for="amount">Assigned amount (£)</label>
                <input
                    id="amount"
                    name="amount"
                    type="number"
                    min="0"
                    max="2147483647"
                    step="1"
                    inputmode="decimal"
                    value="<?= htmlspecialchars($amountInput, ENT_QUOTES, 'UTF-8') ?>"
                    required
                >
                <button type="submit">Save category</button>
            </form>
        </section>

        <section class="spending-categories" aria-labelledby="categories-title">
            <h2 id="categories-title">Your categories</h2>
            <?php if ($loadError): ?>
                <p class="budget-empty">Your categories could not be loaded.</p>
            <?php elseif ($categories): ?>
                <ul>
                    <?php foreach ($categories as $category): ?>
                        <li class="spending-category">
                            <span class="category-icon material-symbols-rounded" aria-hidden="true">account_balance_wallet</span>
                            <span class="category-name"><?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?></span>
                            <span class="category-amounts">
                                <strong>Budget £<?= number_format($category['amount']) ?></strong>
                                <span>Spent £<?= number_format($category['spent']) ?></span>
                            </span>
                            <form class="spent-form" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="set_spent">
                                <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                <label for="spent-<?= $category['id'] ?>">Update spent (£)</label>
                                <input
                                    id="spent-<?= $category['id'] ?>"
                                    name="spent"
                                    type="number"
                                    min="0"
                                    max="2147483647"
                                    step="1"
                                    value="<?= $category['spent'] ?>"
                                    required
                                >
                                <button type="submit">Save spent</button>
                            </form>
                            <form class="delete-category-form" method="POST">
                                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8') ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="category_id" value="<?= $category['id'] ?>">
                                <button type="submit" aria-label="Remove <?= htmlspecialchars($category['name'], ENT_QUOTES, 'UTF-8') ?>">Remove</button>
                            </form>
                        </li>
                    <?php endforeach; ?>
                </ul>
            <?php else: ?>
                <p class="budget-empty">No categories yet. Add one above to set your budget.</p>
            <?php endif; ?>
        </section>
    </main>

    <?php include 'scripts/nav.php'; ?>
</body>
</html>
