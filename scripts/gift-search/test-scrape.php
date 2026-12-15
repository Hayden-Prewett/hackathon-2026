<?php
// Step 1: prove the scraping pipeline works.
// Practice site built for scraping: https://books.toscrape.com/
// Later, swap parse_products() for a parser for your real source.

ini_set('display_errors', 1);
error_reporting(E_ALL);

function fetch_html(string $url): string
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_FOLLOWLOCATION => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERAGENT      => 'GiftFinderBot/0.1 (student hackathon project)',
    ]);
    $html = curl_exec($ch);
    if ($html === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("Fetch failed: $error");
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($status !== 200) {
        throw new RuntimeException("Unexpected HTTP status $status");
    }
    return $html;
}

// Returns a list of products in one consistent shape.
function parse_products(string $html, string $baseUrl, string $store): array
{
    libxml_use_internal_errors(true);
    $dom = new DOMDocument();
    $dom->loadHTML('<?xml encoding="UTF-8">' . $html);
    $xpath = new DOMXPath($dom);

    $products = [];
    foreach ($xpath->query('//article[contains(@class, "product_pod")]') as $node) {
        $name  = $xpath->evaluate('string(.//h3/a/@title)', $node);
        $price = $xpath->evaluate('string(.//p[contains(@class, "price_color")])', $node);
        $href  = $xpath->evaluate('string(.//h3/a/@href)', $node);

        $products[] = [
            'name'     => $name,
            'price'    => (float) preg_replace('/[^0-9.]/', '', $price),
            'shipping' => 0.0, // unknown for this site, so treated as free
            'store'    => $store,
            'url'      => rtrim($baseUrl, '/') . '/' . ltrim($href, '/'),
        ];
    }
    return $products;
}

try {
    $baseUrl  = 'https://books.toscrape.com';
    $html     = fetch_html($baseUrl . '/');
    $products = parse_products($html, $baseUrl, 'Books to Scrape');

    // Sort by total cost (price + shipping), cheapest first.
    usort($products, fn($a, $b) => ($a['price'] + $a['shipping']) <=> ($b['price'] + $b['shipping']));
    $cheapest = array_slice($products, 0, 5);
} catch (RuntimeException $e) {
    $cheapest = [];
    $message  = $e->getMessage();
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Scraper test</title>
</head>
<body>
    <h1>Scraper test: 5 cheapest results</h1>
    <?php if (isset($message)): ?>
        <p>Error: <?= htmlspecialchars($message) ?></p>
    <?php else: ?>
        <ol>
            <?php foreach ($cheapest as $p): ?>
                <li>
                    <a href="<?= htmlspecialchars($p['url']) ?>"><?= htmlspecialchars($p['name']) ?></a>
                    - &pound;<?= number_format($p['price'] + $p['shipping'], 2) ?>
                    (<?= htmlspecialchars($p['store']) ?>)
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</body>
</html>
