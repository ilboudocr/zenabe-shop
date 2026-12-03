<?php
/** @var string $action @var ?array $customer @var array $errors @var array $orders @var ?array $order */
$tab = $action;
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Accueil</a><span>/</span>Mon compte</nav>
        <h1 style="margin:0"><?= $customer ? 'Bonjour ' . e($customer['first_name']) : 'Mon compte' ?></h1>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container">
        <?php if (!$customer): ?>
            <div class="auth-layout">
                <div style="border:1px solid var(--line);border-radius:var(--radius-lg);padding:24px">
                    <h2 style="font-size:1.3rem">Connexion</h2>
                    <?php if ($tab === 'inscription'): ?>
                        <form method="post" action="<?= url('compte.php?action=inscription') ?>">
                            <?= csrf_field() ?>
                            <div class="form-grid">
                                <div class="field"><label for="first_name">Prénom *</label>
                                    <input id="first_name" type="text" name="first_name" required maxlength="80" value="<?= e(old('first_name')) ?>"><?= error_for($errors, 'first_name') ?></div>
                                <div class="field"><label for="last_name">Nom *</label>
                                    <input id="last_name" type="text" name="last_name" required maxlength="80" value="<?= e(old('last_name')) ?>"><?= error_for($errors, 'last_name') ?></div>
                            </div>
                            <div class="field"><label for="phone">Téléphone *</label>
                                <input id="phone" type="tel" name="phone" required maxlength="30" value="<?= e(old('phone')) ?>"><?= error_for($errors, 'phone') ?></div>
                            <div class="field"><label for="email">E-mail</label>
                                <input id="email" type="email" name="email" maxlength="180" value="<?= e(old('email')) ?>"><?= error_for($errors, 'email') ?></div>
                            <div class="field"><label for="city">Ville</label>
                                <input id="city" type="text" name="city" maxlength="80" value="<?= e(old('city', 'Ouagadougou')) ?>"></div>
                            <div class="field"><label for="password">Mot de passe * (8 caractères minimum)</label>
                                <input id="password" type="password" name="password" required minlength="8"><?= error_for($errors, 'password') ?></div>
                            <div class="field"><label for="password_confirm">Confirmer le mot de passe *</label>
                                <input id="password_confirm" type="password" name="password_confirm" required minlength="8"><?= error_for($errors, 'password_confirm') ?></div>
                            <button class="btn btn--primary btn--block" type="submit">Créer mon compte</button>
                        </form>
                        <p class="small muted mt-2">Vous avez déjà un compte ?
                            <a href="<?= url('compte.php?action=connexion') ?>" style="color:var(--bordeaux)">Se connecter</a></p>
                    <?php else: ?>
                        <?php if (!empty($errors['global'])): ?><div class="alert alert--error"><?= e($errors['global']) ?></div><?php endif; ?>
                        <form method="post" action="<?= url('compte.php?action=connexion') ?>">
                            <?= csrf_field() ?>
                            <div class="field"><label for="identifier">Téléphone ou e-mail</label>
                                <input id="identifier" type="text" name="identifier" required value="<?= e(old('identifier')) ?>"></div>
                            <div class="field"><label for="password">Mot de passe</label>
                                <input id="password" type="password" name="password" required></div>
                            <button class="btn btn--primary btn--block" type="submit">Se connecter</button>
                        </form>
                        <p class="small muted mt-2">Pas encore de compte ?
                            <a href="<?= url('compte.php?action=inscription') ?>" style="color:var(--bordeaux)">Créer un compte</a></p>
                        <p class="small muted">Vous pouvez aussi commander sans compte :
                            <a href="<?= url('produits.php') ?>" style="color:var(--bordeaux)">continuer mes achats</a></p>
                    <?php endif; ?>
                </div>
            </div>
        <?php else: ?>
            <div class="account-layout">
                <nav class="account-nav">
                    <a class="<?= $tab === 'profil' ? 'is-active' : '' ?>" href="<?= url('compte.php') ?>">Mon profil</a>
                    <a class="<?= $tab === 'commandes' ? 'is-active' : '' ?>" href="<?= url('compte.php?action=commandes') ?>">Mes commandes</a>
                    <a class="<?= $tab === 'mot-de-passe' ? 'is-active' : '' ?>" href="<?= url('compte.php?action=mot-de-passe') ?>">Mot de passe</a>
                    <a href="<?= url('panier.php') ?>">Mon panier</a>
                    <form method="post" action="<?= url('compte.php?action=deconnexion') ?>" class="mt-2">
                        <?= csrf_field() ?>
                        <button class="link-danger" type="submit">Se déconnecter</button>
                    </form>
                </nav>

                <div>
                    <?php if ($tab === 'commandes'): ?>
                        <h2 style="font-size:1.3rem">Mes commandes</h2>
                        <?php if (!$orders): ?>
                            <p class="muted">Vous n'avez pas encore passé de commande.</p>
                            <a class="btn btn--primary" href="<?= url('produits.php') ?>">Découvrir la boutique</a>
                        <?php else: ?>
                            <?php foreach ($orders as $o): ?>
                                <div class="order-card">
                                    <div class="order-card__head">
                                        <div>
                                            <strong><?= e($o['order_number']) ?></strong><br>
                                            <span class="small muted"><?= e(fr_datetime($o['created_at'])) ?></span>
                                        </div>
                                        <div style="display:flex;gap:8px;flex-wrap:wrap">
                                            <span class="<?= e(order_status_badge($o['status'])) ?>"><?= e(order_status_label($o['status'])) ?></span>
                                            <span class="<?= e(payment_status_badge($o['payment_status'])) ?>"><?= e(payment_status_label($o['payment_status'])) ?></span>
                                        </div>
                                    </div>
                                    <div class="order-line"><span>Total</span><span><strong><?= money((float) $o['total_amount']) ?></strong></span></div>
                                    <a class="btn btn--ghost btn--sm mt-2" href="<?= url('compte.php?action=commande&numero=' . urlencode($o['order_number'])) ?>">Voir le détail</a>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>

                    <?php elseif ($tab === 'commande' && $order): ?>
                        <a class="small muted" href="<?= url('compte.php?action=commandes') ?>">← Retour à mes commandes</a>
                        <h2 style="font-size:1.3rem;margin-top:10px">Commande <?= e($order['order_number']) ?></h2>
                        <div class="order-box">
                            <div class="order-box__head">
                                <span class="small muted"><?= e(fr_datetime($order['created_at'])) ?></span>
                                <span class="<?= e(order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span>
                            </div>
                            <?php foreach ($order['items'] as $item): ?>
                                <div class="order-line">
                                    <span><?= (int) $item['quantity'] ?> × <?= e($item['product_name']) ?>
                                        <?php if ($item['size']): ?><span class="muted small">(<?= e($item['size']) ?>)</span><?php endif; ?></span>
                                    <span><?= money((float) $item['line_total']) ?></span>
                                </div>
                            <?php endforeach; ?>
                            <div class="order-line" style="font-weight:700;border-top:1px solid var(--line);margin-top:10px;padding-top:10px">
                                <span>Total</span><span><?= money((float) $order['total_amount']) ?></span>
                            </div>
                        </div>
                        <p class="small muted">Livraison : <?= e($order['address']) ?>, <?= e($order['city']) ?><br>
                            Paiement : <?= e(payment_method_label($order['payment_method'])) ?></p>

                    <?php elseif ($tab === 'mot-de-passe'): ?>
                        <h2 style="font-size:1.3rem">Changer mon mot de passe</h2>
                        <form method="post" action="<?= url('compte.php?action=mot-de-passe') ?>" style="max-width:420px">
                            <?= csrf_field() ?>
                            <div class="field"><label for="current_password">Mot de passe actuel</label>
                                <input id="current_password" type="password" name="current_password" required></div>
                            <div class="field"><label for="new_password">Nouveau mot de passe</label>
                                <input id="new_password" type="password" name="new_password" required minlength="8"><?= error_for($errors, 'new_password') ?></div>
                            <div class="field"><label for="new_password_confirm">Confirmer</label>
                                <input id="new_password_confirm" type="password" name="new_password_confirm" required minlength="8"></div>
                            <button class="btn btn--primary" type="submit">Modifier</button>
                        </form>

                    <?php else: ?>
                        <h2 style="font-size:1.3rem">Mon profil</h2>
                        <form method="post" action="<?= url('compte.php?action=profil') ?>" style="max-width:640px">
                            <?= csrf_field() ?>
                            <div class="form-grid">
                                <div class="field"><label for="first_name">Prénom</label>
                                    <input id="first_name" type="text" name="first_name" required maxlength="80" value="<?= e(old('first_name', $customer['first_name'])) ?>"><?= error_for($errors, 'first_name') ?></div>
                                <div class="field"><label for="last_name">Nom</label>
                                    <input id="last_name" type="text" name="last_name" required maxlength="80" value="<?= e(old('last_name', $customer['last_name'])) ?>"><?= error_for($errors, 'last_name') ?></div>
                                <div class="field"><label for="phone">Téléphone</label>
                                    <input id="phone" type="tel" name="phone" required maxlength="30" value="<?= e(old('phone', $customer['phone'])) ?>"><?= error_for($errors, 'phone') ?></div>
                                <div class="field"><label for="email">E-mail</label>
                                    <input id="email" type="email" name="email" maxlength="180" value="<?= e(old('email', $customer['email'])) ?>"><?= error_for($errors, 'email') ?></div>
                                <div class="field"><label for="city">Ville</label>
                                    <input id="city" type="text" name="city" maxlength="80" value="<?= e(old('city', $customer['city'])) ?>"></div>
                                <div class="field"><label for="quartier">Quartier</label>
                                    <input id="quartier" type="text" name="quartier" maxlength="120" value="<?= e(old('quartier', $customer['quartier'])) ?>"></div>
                            </div>
                            <div class="field"><label for="address">Adresse</label>
                                <input id="address" type="text" name="address" maxlength="255" value="<?= e(old('address', $customer['address'])) ?>"></div>
                            <button class="btn btn--primary" type="submit">Enregistrer</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>
</section>
