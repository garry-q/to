<?php

date_default_timezone_set('Europe/Tallinn');


$db = require __DIR__ . '/db.php';
$stmt = $db->prepare('SELECT slug, target FROM links');
$stmt->execute();
$links = [];
foreach ($stmt->fetchAll(PDO::FETCH_ASSOC) as $row) {
    $links[$row['slug']] = $row['target'];
}

/*
 * Parse request URI and remove query parameters
 */
$path = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
$slug = trim(str_replace('/to/', '', $path), '/');

/*
 * Validate short link
 */
if (!isset($links[$slug])) {
    http_response_code(404);
    echo 'Short link not found';
    exit;
}

$target = $links[$slug];

/*
 * Current local timestamp (Europe/Tallinn)
 */
$now = date('Y-m-d H:i:s');

/*
 * Log click data
 */
$stmt = $db->prepare(
    'INSERT INTO clicks
     (slug, target, ts, ip, user_agent, referer, method, host, request_uri)
     VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?)'
);

$stmt->execute([
    $slug,
    $target,
    $now,
    $_SERVER['REMOTE_ADDR']     ?? null,
    $_SERVER['HTTP_USER_AGENT'] ?? null,
    $_SERVER['HTTP_REFERER']    ?? null,
    $_SERVER['REQUEST_METHOD']  ?? null,
    $_SERVER['HTTP_HOST']       ?? null,
    $_SERVER['REQUEST_URI']     ?? null,
]);

/*
 * Update last accessed time
 */
$update = $db->prepare('UPDATE links SET last_accessed = ? WHERE slug = ?');
$update->execute([$now, $slug]);

/*
 * Temporary redirect
 */
header('Location: ' . $target, true, 302);
exit;
