      <?php
// Serper.dev (Google Shopping) helper for the gift finder.
// Results use the same shape as ebay.php, so the page, sorting and budget flags work with both:
// name, price, currency, shipping (a number or null), store, url, image,
// plus delivery_note, rating and rating_count (any of these can be null).

require_once __DIR__ . '/ebay.php';   // gives us item_total() and sort_by_total()

function serper_parse_price(string $text): float
{
    // "£1,299.00" becomes 1299.00
    return (float) preg_replace('/[^0-9.]/', '', str_replace(',', '', $text));
}

// Returns [shipping, note]. Shipping is a number only when Google states it clearly.
function serper_parse_delivery(string $text): array
{
    $text = trim($text);
    if ($text === '') {
        return [null, null];
    }
    // "Free delivery" and "Free delivery by Sat" are free.
    // "Free delivery on £45+" is not guaranteed, so it stays as a note.
    if (preg_match('/^free delivery(?!\s+on)/i', $text)) {
        return [0.0, null];
    }
    if (stripos($text, 'free') === false && preg_match('/£\s*([0-9]+(?:\.[0-9]+)?)/', $text, $m)) {
        return [(float) $m[1], null];
    }
    return [null, $text];
}

function serper_filter_low_price_outliers(array $results): array
{
    $prices = array_column($results, 'price');
    if (count($prices) < 3) {
        return $results;
    }

    sort($prices, SORT_NUMERIC);
    $middle = intdiv(count($prices), 2);
    $median = count($prices) % 2 === 0
        ? ($prices[$middle - 1] + $prices[$middle]) / 2
        : $prices[$middle];
    $minimumExpectedPrice = $median * 0.5;

    return array_values(array_filter(
        $results,
        fn($item) => $item['price'] >= $minimumExpectedPrice
    ));
}

function serper_search(array $cfg, string $query, int $limit = 40): array
{
    // Each shopping search costs credits, so reuse results for the same search for 10 minutes.
    $cacheFile = sys_get_temp_dir() . '/serper_cache_' . md5(strtolower($query) . $limit) . '.json';
    if (is_file($cacheFile) && filemtime($cacheFile) > time() - 600) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached)) {
            return serper_filter_low_price_outliers($cached);
        }
    }

    $ch = curl_init('https://google.serper.dev/shopping');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 15,
        CURLOPT_HTTPHEADER     => [
            'X-API-KEY: ' . $cfg['serper_api_key'],
            'Content-Type: application/json',
        ],
        CURLOPT_POSTFIELDS     => json_encode(['q' => $query, 'gl' => 'gb', 'hl' => 'en', 'num' => $limit]),
    ]);
    $body = curl_exec($ch);
    if ($body === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("Serper request failed: $error");
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($body, true);
    if ($status !== 200 || !is_array($data)) {
        $message = is_array($data) ? ($data['message'] ?? "HTTP $status") : "HTTP $status";
        throw new RuntimeException("Serper request failed: $message");
    }

    $results = [];
    foreach ($data['shopping'] ?? [] as $item) {
        $price = serper_parse_price($item['price'] ?? '');
        if ($price <= 0) {
            continue;   // no usable price, so it can't be ranked
        }
        [$shipping, $note] = serper_parse_delivery($item['delivery'] ?? '');
        $title = $item['title'] ?? '';

        // Some results have no link, so fall back to a Google Shopping search for that product.
        $url = $item['link'] ?? '';
        if ($url === '') {
            $url = 'https://www.google.com/search?tbm=shop&gl=gb&q=' . rawurlencode($title);
        }

        $results[] = [
            'name'          => $title,
            'price'         => $price,
            'currency'      => 'GBP',
            'shipping'      => $shipping,
            'delivery_note' => $note,
            'store'         => $item['source'] ?? 'Online shop',
            'url'           => $url,
            'image'         => $item['imageUrl'] ?? '',
            'rating'        => isset($item['rating']) ? (float) $item['rating'] : null,
            'rating_count'  => isset($item['ratingCount']) ? (int) $item['ratingCount'] : null,
        ];
    }

    $results = serper_filter_low_price_outliers($results);
    file_put_contents($cacheFile, json_encode($results));
    return $results;
}
