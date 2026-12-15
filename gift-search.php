<?php
session_start();
// If your other pages redirect logged-out users to login.php, copy that check from view-budget.php here.

require __DIR__ . '/scripts/gift-search/ebay.php';

function gift_money(float $amount, string $currency): string
{
    $symbol = $currency === 'GBP' ? '£' : $currency . ' ';
    return $symbol . number_format($amount, 2);
}

$query    = trim($_GET['q'] ?? '');
$max      = (float) ($_GET['max'] ?? 0);   // 0 means no budget set
$searched = $query !== '';
$items    = [];
$error    = null;

if ($searched) {
    $configFile = __DIR__ . '/scripts/gift-search/config.local.php';
    if (!is_file($configFile)) {
        $error = 'Gift search isn\'t set up on this computer yet. Add the eBay keys in scripts/gift-search/config.local.php.';
    } else {
        try {
            $cfg   = require $configFile;
            $items = array_slice(sort_by_total(ebay_search($cfg, $query, 20)), 0, 10);
        } catch (RuntimeException $e) {
            error_log('Gift search: ' . $e->getMessage());
            $error = 'We couldn\'t reach eBay just now. Try again in a minute.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Xmas Budget Gift Finder</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="gift-search.css">
</head>
<body>
    <main class="gift-page">
        <h1>Gift finder</h1>
        <p class="gift-hint">Compare eBay prices for a gift, delivery included.</p>

        <form class="gift-card" method="get" action="gift-search.php">
            <label for="q">What gift are you looking for?</label>
            <input type="text" id="q" name="q" value="<?= htmlspecialchars($query) ?>"
                   placeholder="Wireless headphones" maxlength="100" required>

            <label for="max">Your budget</label>
            <div class="gift-money">
                <span aria-hidden="true">&pound;</span>
                <input type="number" id="max" name="max" min="0" step="0.01"
                       value="<?= $max > 0 ? htmlspecialchars((string) $max) : '' ?>" placeholder="60.00">
            </div>

            <button class="gift-button" type="submit">Find prices</button>
        </form>

        <?php if ($error): ?>
            <p class="gift-message gift-message--error" role="alert"><?= htmlspecialchars($error) ?></p>
        <?php elseif ($searched && !$items): ?>
            <p class="gift-message">No results for “<?= htmlspecialchars($query) ?>”. Try fewer or simpler words.</p>
        <?php elseif ($items): ?>
            <h2>Cheapest for “<?= htmlspecialchars($query) ?>”</h2>
            <ol class="gift-results">
                <?php foreach ($items as $i => $p): ?>
                    <?php
                        $total    = item_total($p);
                        $currency = $p['currency'];
                        $safeUrl  = str_starts_with($p['url'], 'https://') ? $p['url'] : '';
                    ?>
                    <li class="gift-result<?= $i === 0 ? ' gift-result--cheapest' : '' ?>">
                        <?php if ($p['image'] !== ''): ?>
                            <img src="<?= htmlspecialchars($p['image']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <div class="gift-noimage" aria-hidden="true"></div>
                        <?php endif; ?>

                        <div class="gift-info">
                            <?php if ($i === 0): ?><span class="gift-badge">Cheapest</span><?php endif; ?>
                            <h3 class="gift-name"><?= htmlspecialchars($p['name']) ?></h3>
                            <p class="gift-total"><?= htmlspecialchars(gift_money($total, $currency)) ?></p>
                            <p class="gift-breakdown">
                                Item <?= htmlspecialchars(gift_money($p['price'], $currency)) ?>,
                                <?php if ($p['shipping'] === null): ?>
                                    shipping not listed
                                <?php elseif ($p['shipping'] == 0): ?>
                                    free shipping
                                <?php else: ?>
                                    shipping <?= htmlspecialchars(gift_money($p['shipping'], $currency)) ?>
                                <?php endif; ?>
                            </p>
                            <?php if ($max > 0): ?>
                                <?php if ($total <= $max): ?>
                                    <p class="gift-budget gift-budget--under"><?= htmlspecialchars(gift_money($max - $total, $currency)) ?> under budget</p>
                                <?php else: ?>
                                    <p class="gift-budget gift-budget--over"><?= htmlspecialchars(gift_money($total - $max, $currency)) ?> over budget</p>
                                <?php endif; ?>
                            <?php endif; ?>
                            <?php if ($safeUrl !== ''): ?>
                                <a class="gift-link" href="<?= htmlspecialchars($safeUrl) ?>" target="_blank" rel="noopener noreferrer">View on eBay</a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </main>

    <!-- Shared site navigation -->
    <?php include 'scripts/nav.php'; ?>
</body>
</html>
