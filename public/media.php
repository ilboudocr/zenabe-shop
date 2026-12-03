<?php
/**
 * Service d'images : diffuse les fichiers de storage/uploads de façon contrôlée.
 * Empêche toute traversée de répertoire et limite les types servis.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

$requested = (string) ($_GET['f'] ?? '');
$file = basename($requested);
$path = BASE_PATH . '/storage/uploads/products/' . $file;

$allowed = ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif'];
$extension = strtolower(pathinfo($file, PATHINFO_EXTENSION));

if ($file === '' || !in_array($extension, $allowed, true) || !is_file($path)) {
    http_response_code(404);
    header('Content-Type: image/svg+xml');
    readfile(BASE_PATH . '/public/assets/images/placeholder.svg');
    exit;
}

$mime = match ($extension) {
    'jpg', 'jpeg' => 'image/jpeg',
    'png'         => 'image/png',
    'webp'        => 'image/webp',
    'svg'         => 'image/svg+xml',
    'gif'         => 'image/gif',
    default       => 'application/octet-stream',
};

header('Content-Type: ' . $mime);
header('Content-Length: ' . filesize($path));
header('Cache-Control: public, max-age=2592000, immutable');
header('X-Content-Type-Options: nosniff');
readfile($path);
