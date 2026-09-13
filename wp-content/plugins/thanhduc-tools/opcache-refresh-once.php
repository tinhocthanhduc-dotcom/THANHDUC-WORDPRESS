<?php
/**
 * Temporary one-time OPcache refresh helper for Thanh Duc Tools.
 * Remove immediately after verification.
 */

$key = isset($_GET['key']) ? (string) $_GET['key'] : '';
if (!hash_equals('tdt-20260913-opcache-refresh', $key)) {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'error' => 'forbidden']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');

$root = __DIR__;
$results = [];
$count = 0;
$success = 0;

if (!function_exists('opcache_invalidate')) {
    echo json_encode([
        'ok' => false,
        'error' => 'opcache_invalidate_unavailable',
    ]);
    exit;
}

$iterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root, FilesystemIterator::SKIP_DOTS)
);

foreach ($iterator as $fileInfo) {
    if (!$fileInfo->isFile() || strtolower($fileInfo->getExtension()) !== 'php') {
        continue;
    }

    $path = $fileInfo->getPathname();
    $count++;
    $invalidated = @opcache_invalidate($path, true);
    if ($invalidated) {
        $success++;
    }

    $results[] = [
        'file' => str_replace($root . DIRECTORY_SEPARATOR, '', $path),
        'invalidated' => (bool) $invalidated,
    ];
}

echo json_encode([
    'ok' => true,
    'probe' => 'opcache-refresh-once',
    'opcache_validate_timestamps' => ini_get('opcache.validate_timestamps'),
    'files_checked' => $count,
    'files_invalidated' => $success,
    'results' => $results,
]);
