<?php
declare(strict_types=1);

namespace App\Services;

use RuntimeException;

/**
 * Téléversement sécurisé des images produits et du logo.
 * Vérifications : erreur PHP, taille, type MIME réel, extension, image valide.
 */
final class UploadService
{
    private const ALLOWED = ['image/jpeg' => 'jpg', 'image/png' => 'png', 'image/webp' => 'webp'];

    /** @return string Nom de fichier enregistré (ex: 20261130-a1b2c3.jpg) */
    public static function image(array $file, string $subdir = 'products'): string
    {
        if (!isset($file['error']) || is_array($file['error'])) {
            throw new RuntimeException('Téléversement invalide.');
        }
        if ($file['error'] === UPLOAD_ERR_NO_FILE) {
            throw new RuntimeException('Aucun fichier sélectionné.');
        }
        if ($file['error'] !== UPLOAD_ERR_OK) {
            throw new RuntimeException('Erreur lors du téléversement (code ' . $file['error'] . ').');
        }

        $maxBytes = (int) config('security.upload_max_bytes', 3145728);
        if ((int) $file['size'] > $maxBytes) {
            throw new RuntimeException('Image trop volumineuse (max ' . round($maxBytes / 1048576, 1) . ' Mo).');
        }
        if (!is_uploaded_file($file['tmp_name'])) {
            throw new RuntimeException('Fichier non reconnu par le serveur.');
        }

        $finfo = new \finfo(FILEINFO_MIME_TYPE);
        $mime = (string) $finfo->file($file['tmp_name']);
        if (!isset(self::ALLOWED[$mime])) {
            throw new RuntimeException('Format non autorisé. Utilisez JPG, PNG ou WEBP.');
        }

        // Vérifie que le contenu est réellement une image exploitable.
        $info = @getimagesize($file['tmp_name']);
        if ($info === false) {
            throw new RuntimeException('Le fichier n\'est pas une image valide.');
        }

        $dir = BASE_PATH . '/storage/uploads/' . trim($subdir, '/');
        if (!is_dir($dir) && !@mkdir($dir, 0775, true)) {
            throw new RuntimeException('Impossible de créer le dossier de destination.');
        }

        $name = date('Ymd') . '-' . bin2hex(random_bytes(6)) . '.' . self::ALLOWED[$mime];
        $target = $dir . '/' . $name;

        if (!move_uploaded_file($file['tmp_name'], $target)) {
            throw new RuntimeException('Échec de l\'enregistrement du fichier.');
        }
        @chmod($target, 0644);

        // Protection : interdit toute exécution dans le dossier des médias.
        $htaccess = BASE_PATH . '/storage/uploads/.htaccess';
        if (!is_file($htaccess)) {
            @file_put_contents($htaccess, "php_flag engine off\n<FilesMatch \"\\.(php|phtml|phar|cgi|pl)$\">\n  Require all denied\n</FilesMatch>\nOptions -Indexes\n");
        }

        self::optimize($target, $mime);
        return $name;
    }

    /** Redimensionne les images trop grandes pour accélérer le chargement mobile. */
    private static function optimize(string $path, string $mime, int $maxWidth = 1400): void
    {
        if (!function_exists('imagecreatetruecolor')) {
            return;
        }
        [$width, $height] = @getimagesize($path) ?: [0, 0];
        if ($width <= $maxWidth) {
            return;
        }
        $ratio = $maxWidth / $width;
        $newWidth = $maxWidth;
        $newHeight = (int) round($height * $ratio);

        $source = match ($mime) {
            'image/jpeg' => @imagecreatefromjpeg($path),
            'image/png'  => @imagecreatefrompng($path),
            'image/webp' => @imagecreatefromwebp($path),
            default      => null,
        };
        if (!$source) {
            return;
        }
        $target = imagecreatetruecolor($newWidth, $newHeight);
        imagealphablending($target, false);
        imagesavealpha($target, true);
        imagecopyresampled($target, $source, 0, 0, 0, 0, $newWidth, $newHeight, $width, $height);

        match ($mime) {
            'image/jpeg' => imagejpeg($target, $path, 85),
            'image/png'  => imagepng($target, $path, 7),
            'image/webp' => imagewebp($target, $path, 85),
            default      => null,
        };
        imagedestroy($source);
        imagedestroy($target);
    }

    public static function delete(string $filename): void
    {
        $safe = basename($filename);
        $path = BASE_PATH . '/storage/uploads/products/' . $safe;
        if (is_file($path)) {
            @unlink($path);
        }
    }
}
