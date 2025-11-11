<?php
// dirlist.php
// Endpoint yang dipanggil oleh fetch di index.php
header('Content-Type: application/json; charset=utf-8');

$allowed = [
    'praktikum_sqlinjection-main',
    'praktikum_xss-main',
    'demo-app',
    'broken-access-control-main'
];

// ambil path, decode, normalize
$raw = isset($_GET['path']) ? $_GET['path'] : '';
$raw = trim(urldecode($raw));
$raw = str_replace('\\', '/', $raw);
$raw = preg_replace('#\.\.+#', '', $raw);

// jika kosong, kembalikan daftar proyek (whitelist) agar UI bisa menampilkan
if ($raw === '') {
    $items = [];
    foreach ($allowed as $name) {
        $items[] = [
            'name' => $name . '/',
            'is_dir' => true,
            'href' => rawurlencode($name)
        ];
    }
    echo json_encode(['ok' => true, 'path' => '', 'items' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

// jika path mengandung parent segments, ambil segmen terakhir
$parts = explode('/', trim($raw, '/'));
$last = end($parts);
$rel = $last;

// periksa whitelist
if (!in_array($rel, $allowed, true)) {
    http_response_code(400);
    echo json_encode(['ok' => false, 'error' => 'Folder tidak diizinkan']);
    exit;
}

$dir = __DIR__ . DIRECTORY_SEPARATOR . $rel;
if (!is_dir($dir)) {
    http_response_code(404);
    echo json_encode(['ok' => false, 'error' => 'Folder tidak ditemukan']);
    exit;
}

$items = [];
$files = scandir($dir);
if ($files === false) {
    http_response_code(500);
    echo json_encode(['ok' => false, 'error' => 'Gagal membaca folder']);
    exit;
}

foreach ($files as $f) {
    if ($f === '.' || $f === '..') continue;
    $full = $dir . DIRECTORY_SEPARATOR . $f;
    $isDir = is_dir($full);
    $name = $f . ($isDir ? '/' : '');
    $href = implode('/', array_map('rawurlencode', [$rel, $f]));
    $items[] = [
        'name' => $name,
        'is_dir' => $isDir,
        'href' => $href
    ];
}

// urutkan: folder dulu lalu file
usort($items, function ($a, $b) {
    if ($a['is_dir'] === $b['is_dir']) return strcasecmp($a['name'], $b['name']);
    return $a['is_dir'] ? -1 : 1;
});

echo json_encode(['ok' => true, 'path' => $rel . '/', 'items' => $items], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
