<?php /** @var int $code @var string $title @var string $message */ ?>
<section class="page-error">
    <div class="container text-center">
        <p class="error-code"><?= (int) $code ?></p>
        <h1 style="font-size:1.8rem"><?= e($title) ?></h1>
        <p class="muted" style="max-width:52ch;margin:0 auto 22px"><?= e($message) ?></p>
        <div style="display:flex;gap:10px;justify-content:center;flex-wrap:wrap">
            <a class="btn btn--primary" href="<?= url() ?>">Retour à l'accueil</a>
            <a class="btn btn--ghost" href="<?= url('produits.php') ?>">Voir la boutique</a>
        </div>
    </div>
</section>
