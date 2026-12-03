<?php
/** @var array $items @var float $subtotal @var array $zones @var array $coupon @var ?array $customer @var array $errors */
$discount = $coupon['discount'] ?? 0.0;
$orange = setting('orange_money_number', '');
$moov = setting('moov_money_number', '');
$fullName = trim((string) ($customer['first_name'] ?? '') . ' ' . (string) ($customer['last_name'] ?? ''));
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url('panier.php') ?>">Panier</a><span>/</span>Commande</nav>
        <h1 style="margin:0">Finaliser ma commande</h1>
    </div>
</section>

<section class="section" style="padding-top:30px">
    <div class="container">
        <div class="steps">
            <span>1. Panier</span><span class="is-active">2. Coordonnées &amp; paiement</span><span>3. Confirmation</span>
        </div>

        <?php if ($errors): ?>
            <div class="alert alert--error">
                <strong>Merci de corriger les points suivants :</strong>
                <ul><?php foreach ($errors as $error): ?><li><?= e($error) ?></li><?php endforeach; ?></ul>
            </div>
        <?php endif; ?>

        <form method="post" action="<?= url('commande.php') ?>" class="checkout-layout" novalidate>
            <?= csrf_field() ?>
            <div>
                <div style="border:1px solid var(--line);border-radius:var(--radius-lg);padding:22px">
                    <h2 style="font-size:1.3rem">Vos coordonnées</h2>
                    <div class="form-grid">
                        <div class="field">
                            <label for="name">Nom complet *</label>
                            <input id="name" type="text" name="name" required maxlength="160" value="<?= e(old('name', $fullName)) ?>">
                            <?= error_for($errors, 'name') ?>
                        </div>
                        <div class="field">
                            <label for="phone">Téléphone *</label>
                            <input id="phone" type="tel" name="phone" required maxlength="30" inputmode="tel"
                                   placeholder="+226 70 00 00 00" value="<?= e(old('phone', $customer['phone'] ?? '')) ?>">
                            <?= error_for($errors, 'phone') ?>
                        </div>
                        <div class="field">
                            <label for="email">E-mail (facultatif)</label>
                            <input id="email" type="email" name="email" maxlength="180" value="<?= e(old('email', $customer['email'] ?? '')) ?>">
                            <?= error_for($errors, 'email') ?>
                        </div>
                        <div class="field">
                            <label for="zone">Zone de livraison *</label>
                            <select id="zone" name="zone_id" required data-zone-select>
                                <option value="">Choisir une zone…</option>
                                <?php foreach ($zones as $zone): ?>
                                    <option value="<?= (int) $zone['id'] ?>" data-fee="<?= (float) $zone['fee'] ?>"
                                        <?= (string) old('zone_id') === (string) $zone['id'] ? 'selected' : '' ?>>
                                        <?= e($zone['name']) ?> — <?= money((float) $zone['fee']) ?>
                                        <?= $zone['estimated_days'] ? ' (' . e($zone['estimated_days']) . ')' : '' ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                            <?= error_for($errors, 'zone_id') ?>
                        </div>
                        <div class="field">
                            <label for="city">Ville *</label>
                            <input id="city" type="text" name="city" required maxlength="80" value="<?= e(old('city', $customer['city'] ?? 'Ouagadougou')) ?>">
                            <?= error_for($errors, 'city') ?>
                        </div>
                        <div class="field">
                            <label for="quartier">Quartier</label>
                            <input id="quartier" type="text" name="quartier" maxlength="120" value="<?= e(old('quartier', $customer['quartier'] ?? '')) ?>">
                            <?= error_for($errors, 'quartier') ?>
                        </div>
                    </div>
                    <div class="field">
                        <label for="address">Adresse de livraison *</label>
                        <input id="address" type="text" name="address" required maxlength="255"
                               placeholder="Rue, secteur, repère…" value="<?= e(old('address', $customer['address'] ?? '')) ?>">
                        <?= error_for($errors, 'address') ?>
                    </div>
                    <div class="field mb-0">
                        <label for="notes">Instructions complémentaires</label>
                        <textarea id="notes" name="notes" maxlength="500" placeholder="Heure de livraison souhaitée, précisions…"><?= e(old('notes')) ?></textarea>
                    </div>
                </div>

                <div style="border:1px solid var(--line);border-radius:var(--radius-lg);padding:22px;margin-top:20px">
                    <h2 style="font-size:1.3rem">Mode de paiement</h2>
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="cod" <?= old('payment_method', 'cod') === 'cod' ? 'checked' : '' ?>>
                        <span><strong>Paiement à la livraison</strong>
                            <span>Vous réglez en espèces à la réception de votre colis.</span></span>
                    </label>
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="orange_money" <?= old('payment_method') === 'orange_money' ? 'checked' : '' ?>>
                        <span><strong>Orange Money</strong>
                            <span>Transfert au numéro marchand<?= $orange ? ' ' . e($orange) : ' (communiqué après la commande)' ?>. Vous saisirez la référence de transaction après validation.</span></span>
                    </label>
                    <label class="pay-option">
                        <input type="radio" name="payment_method" value="moov_money" <?= old('payment_method') === 'moov_money' ? 'checked' : '' ?>>
                        <span><strong>Moov Money</strong>
                            <span>Transfert au numéro marchand<?= $moov ? ' ' . e($moov) : ' (communiqué après la commande)' ?>. Vous saisirez la référence de transaction après validation.</span></span>
                    </label>
                    <?= error_for($errors, 'payment_method') ?>
                    <p class="summary__note">Aucun paiement n'est validé automatiquement : la boutique vérifie chaque transaction avant confirmation.</p>
                </div>
            </div>

            <aside class="summary">
                <h3 style="margin-top:0">Votre commande</h3>
                <?php foreach ($items as $item): ?>
                    <div class="order-line">
                        <span><?= (int) $item['quantity'] ?> × <?= e($item['name']) ?>
                            <?php if ($item['size']): ?><span class="muted small">(<?= e($item['size']) ?>)</span><?php endif; ?>
                        </span>
                        <span><?= money((float) $item['line_total']) ?></span>
                    </div>
                <?php endforeach; ?>
                <div class="summary__row" style="border-top:1px solid var(--line);margin-top:10px;padding-top:12px">
                    <span>Sous-total</span><span><?= money($subtotal) ?></span>
                </div>
                <?php if ($discount > 0): ?>
                    <div class="summary__row" style="color:var(--success)">
                        <span>Remise (<?= e($coupon['coupon']['code']) ?>)</span><span>-<?= money($discount) ?></span>
                    </div>
                <?php endif; ?>
                <div class="summary__row"><span>Livraison</span><span data-delivery-fee>—</span></div>
                <div class="summary__row summary__row--total"><span>Total à payer</span><span data-total><?= money($subtotal - $discount) ?></span></div>
                <button class="btn btn--primary btn--block mt-2" type="submit">Valider ma commande</button>
                <p class="summary__note">En validant, vous acceptez d'être contacté(e) au numéro indiqué pour confirmer la livraison.</p>
            </aside>
        </form>
    </div>
</section>
