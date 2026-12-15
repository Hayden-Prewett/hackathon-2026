<?php
// eBay Browse API helper for the gift finder.
// Each result has the same shape as the practice scraper:
// name, price, shipping (null if eBay doesn't say), store, url, plus currency and image.

function ebay_token(array $cfg): string
{
    // Tokens last about 2 hours, so reuse one instead of requesting it on every page load.
    $cacheFile = sys_get_temp_dir() . '/ebay_token_cache.json';
    if (is_file($cacheFile)) {
        $cached = json_decode((string) file_get_contents($cacheFile), true);
        if (is_array($cached) && ($cached['expires_at'] ?? 0) > time() + 60) {
            return $cached['token'];
        }
    }

    $ch = curl_init('https://api.ebay.com/identity/v1/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST           => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_USERPWD        => $cfg['ebay_client_id'] . ':' . $cfg['ebay_client_secret'],
        CURLOPT_HTTPHEADER     => ['Content-Type: application/x-www-form-urlencoded'],
        CURLOPT_POSTFIELDS     => http_build_query([
            'grant_type' => 'client_credentials',
            'scope'      => 'https://api.ebay.com/oauth/api_scope',
        ]),
    ]);
    $body = curl_exec($ch);
    if ($body === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("eBay token request failed: $error");
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($body, true);
    if ($status !== 200 || empty($data['access_token'])) {
        $message = $data['error_description'] ?? $data['error'] ?? "HTTP $status";
        throw new RuntimeException("eBay token request failed: $message");
    }

    file_put_contents($cacheFile, json_encode([
        'token'      => $data['access_token'],
        'expires_at' => time() + (int) ($data['expires_in'] ?? 7200),
    ]));
    return $data['access_token'];
}

function ebay_search(array $cfg, string $query, int $limit = 20): array
{
    $params = http_build_query([
        'q'      => $query,
        'limit'  => $limit,
        'sort'   => 'price',
        'filter' => 'buyingOptions:{FIXED_PRICE},conditions:{NEW}',
    ]);

    $ch = curl_init('https://api.ebay.com/buy/browse/v1/item_summary/search?' . $params);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 10,
        CURLOPT_HTTPHEADER     => [
            'Authorization: Bearer ' . ebay_token($cfg),
            'X-EBAY-C-MARKETPLACE-ID: ' . ($cfg['ebay_marketplace'] ?? 'EBAY_GB'),
        ],
    ]);
    $body = curl_exec($ch);
    if ($body === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException("eBay search failed: $error");
    }
    $status = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $data = json_decode($body, true);
    if ($status !== 200) {
        $message = $data['errors'][0]['message'] ?? "HTTP $status";
        throw new RuntimeException("eBay search failed: $message");
    }

    $results = [];
    foreach ($data['itemSummaries'] ?? [] as $item) {
        $shipping = null;
        if (isset($item['shippingOptions'][0]['shippingCost']['value'])) {
            $shipping = (float) $item['shippingOptions'][0]['shippingCost']['value'];
        }
        $results[] = [
            'name'     => $item['title'] ?? '',
            'price'    => (float) ($item['price']['value'] ?? 0),
            'currency' => $item['price']['currency'] ?? 'GBP',
            'shipping' => $shipping,
            'store'    => 'eBay',
            'url'      => $item['itemWebUrl'] ?? '',
            'image'    => $item['image']['imageUrl'] ?? '',
        ];
    }
    return $results;
}

// Total cost = price + shipping. Unknown shipping counts as 0, so check the listing before buying.
function item_total(array $item): float
{
    return $item['price'] + ($item['shipping'] ?? 0.0);
}

function sort_by_total(array $items): array
{
    usort($items, fn($a, $b) => item_total($a) <=> item_total($b));
    return $items;
}
