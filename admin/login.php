<?php
/** Connexion à l'espace administrateur (sécurisée + limitation des tentatives). */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Auth;

if (Auth::admin()) {
    redirect('admin/index.php');
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $result = Auth::attemptAdmin((string) post('email'), (string) ($_POST['password'] ?? ''));
    if ($result['ok']) {
        flash('success', $result['message']);
        redirect('admin/index.php');
    }
    $errors['global'] = $result['message'];
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Connexion — Administration <?= e(setting('shop_name', 'ZENABE SHOP')) ?></title>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@500;600&family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= asset('assets/css/admin.css') ?>">
</head>
<body>
<div class="login-wrap">
    <div class="login-card">
        <h1><?= e(setting('shop_name', 'ZENABE SHOP')) ?></h1>
        <p class="sub">Espace administrateur</p>

        <?php if (!empty($errors['global'])): ?>
            <div class="alert alert--error"><?= e($errors['global']) ?></div>
        <?php endif; ?>

        <form method="post" action="<?= admin_url('login.php') ?>" autocomplete="off">
            <?= csrf_field() ?>
            <div class="field">
                <label for="email">Adresse e-mail</label>
                <input id="email" type="email" name="email" required autofocus value="<?= e(post('email')) ?>">
            </div>
            <div class="field">
                <label for="password">Mot de passe</label>
                <input id="password" type="password" name="password" required>
            </div>
            <button class="btn btn--primary btn--block" type="submit">Se connecter</button>
        </form>
        <p class="hint" style="margin-top:16px;text-align:center">
            Accès réservé. Toute tentative est enregistrée.
        </p>
        <p class="hint" style="text-align:center"><a href="<?= url() ?>">← Retour à la boutique</a></p>
    </div>
</div>
</body>
</html>
