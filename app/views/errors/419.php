<?php /* Page 419 : jeton CSRF invalide ou expiré */ ?>
<!DOCTYPE html>
<html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>Session expirée</title><link rel="stylesheet" href="<?= asset('assets/css/style.css') ?>"></head>
<body>
<section class="page-error"><div class="container text-center">
    <p class="error-code">419</p>
    <h1 style="font-size:1.8rem">Votre session a expiré</h1>
    <p class="muted">Pour votre sécurité, le formulaire a été invalidé. Merci de réessayer.</p>
    <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
        <a class="btn btn--primary" href="<?= url() ?>">Retour à l'accueil</a>
        <a class="btn btn--ghost" href="javascript:history.back()">Revenir en arrière</a>
    </div>
</div></section>
</body></html>
