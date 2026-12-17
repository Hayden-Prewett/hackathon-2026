<?php
session_start();
// If your other pages redirect logged-out users to login.php, copy that check from view-budget.php here.

require_once __DIR__ . '/scripts/gift-search/serper.php';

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
    $cfg        = is_file($configFile) ? require $configFile : [];

    if (empty($cfg['serper_api_key'])) {
        $error = 'Gift search isn\'t set up on this computer yet. Add your Serper key in scripts/gift-search/config.local.php.';
    } else {
        try {
            $items = array_slice(sort_by_total(serper_search($cfg, $query, 40)), 0, 10);
        } catch (RuntimeException $e) {
            error_log('Gift search: ' . $e->getMessage());
            $error = 'We couldn\'t fetch prices just now. Try again in a minute.';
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
    <link rel="icon" href="images/favicon.png">
</head>
<body class="gift-body">
    <main class="gift-page">
        <h1><span class="material-symbols-rounded" aria-hidden="true">redeem</span> Gift finder</h1>
        <p class="gift-hint">Compare prices from UK shops for a gift.</p>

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

            <button class="gift-button" id="gift-submit" type="submit">
                <span class="material-symbols-rounded" aria-hidden="true">search</span>
                <span id="gift-submit-label">Find prices</span>
            </button>
        </form>

        <p class="gift-message" id="gift-loading" role="status" hidden>Searching UK shops for the best prices…</p>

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
                        $note     = $p['delivery_note'] ?? null;
                        $rating   = $p['rating'] ?? null;
                        $safeUrl  = str_starts_with($p['url'], 'https://') ? $p['url'] : '';
                    ?>
                    <li class="gift-result<?= $i === 0 ? ' gift-result--cheapest' : '' ?>" style="--i: <?= (int) $i ?>">
                        <?php if ($i === 0): ?><span class="gift-badge">Cheapest</span><?php endif; ?>

                        <?php if ($p['image'] !== ''): ?>
                            <img src="<?= htmlspecialchars($p['image']) ?>" alt="" loading="lazy">
                        <?php else: ?>
                            <div class="gift-noimage" aria-hidden="true">
                                <span class="material-symbols-rounded">redeem</span>
                            </div>
                        <?php endif; ?>

                        <div class="gift-info">
                            <p class="gift-store"><?= htmlspecialchars($p['store']) ?></p>
                            <h3 class="gift-name"><?= htmlspecialchars($p['name']) ?></h3>
                            <?php if ($rating !== null): ?>
                                <p class="gift-rating">&#9733; <?= number_format($rating, 1) ?><?php if (!empty($p['rating_count'])): ?> (<?= number_format($p['rating_count']) ?> reviews)<?php endif; ?></p>
                            <?php endif; ?>
                            <p class="gift-total"><?= htmlspecialchars(gift_money($total, $currency)) ?></p>
                            <p class="gift-breakdown">
                                Item <?= htmlspecialchars(gift_money($p['price'], $currency)) ?>,
                                <?php if ($p['shipping'] === null): ?>
                                    <?= $note ? htmlspecialchars(lcfirst($note)) : 'delivery not listed' ?>
                                <?php elseif ($p['shipping'] == 0): ?>
                                    free delivery
                                <?php else: ?>
                                    delivery <?= htmlspecialchars(gift_money($p['shipping'], $currency)) ?>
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
                                <a class="gift-link" href="<?= htmlspecialchars($safeUrl) ?>" target="_blank" rel="noopener noreferrer">
                                    View deal
                                    <span class="material-symbols-rounded" aria-hidden="true">open_in_new</span>
                                </a>
                            <?php endif; ?>
                        </div>
                    </li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
    </main>

    <!-- Shared site navigation -->
    <?php include 'scripts/nav.php'; ?>

    <script>
    // Shows a "searching" state while prices are fetched, and resets it if the user comes back.
    (function () {
        var form    = document.querySelector('.gift-page form');
        var button  = document.getElementById('gift-submit');
        var label   = document.getElementById('gift-submit-label');
        var loading = document.getElementById('gift-loading');
        if (!form) { return; }

        form.addEventListener('submit', function () {
            button.disabled = true;
            label.textContent = 'Searching…';
            loading.hidden = false;
        });
        window.addEventListener('pageshow', function () {
            button.disabled = false;
            label.textContent = 'Find prices';
            loading.hidden = true;
        });
    })();
    </script>
</body>
</html>
