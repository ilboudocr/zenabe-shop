<?php
/**
 * ZENABE SHOP — amorçage de l'espace administrateur.
 * Toutes les pages /admin exigent une session administrateur valide.
 */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Services\Auth;

/** URL d'une page d'administration. */
function admin_url(string $path = ''): string
{
    return rtrim((string) config('app.url'), '/') . '/admin/' . ltrim($path, '/');
}

/** L'administrateur courant (ou redirection vers la connexion). */
function current_admin(): array
{
    return Auth::requireAdmin();
}

/** Exige un rôle super administrateur. */
function require_super_admin(): array
{
    $admin = current_admin();
    if (($admin['role'] ?? '') !== 'super_admin') {
        flash('error', 'Cette section est réservée au super administrateur.');
        redirect('admin/index.php');
    }
    return $admin;
}
