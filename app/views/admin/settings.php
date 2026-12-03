<?php
/** @var array $settings @var array $admins @var array $errors */
$val = static fn (string $key, string $default = '') => e($settings[$key] ?? $default);
$errorBlock = static function () use ($errors): string {
    if (!$errors) {
        return '';
    }
    $html = '<div class="alert alert--error"><ul>';
    foreach ($errors as $error) {
        $html .= '<li>' . e($error) . '</li>';
    }
    return $html . '</ul></div>';
};
?>
<?= $errorBlock() ?>

<div class="panel" id="identity">
    <div class="panel__head"><h2>Identité de la boutique</h2></div>
    <div class="panel__body">
        <form method="post" enctype="multipart/form-data" action="<?= admin_url('parametres.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="identity">
            <div class="form-grid">
                <div class="field"><label for="shop_name">Nom de la boutique *</label>
                    <input id="shop_name" type="text" name="shop_name" required maxlength="80" value="<?= $val('shop_name', 'ZENABE SHOP') ?>"></div>
                <div class="field"><label for="shop_slogan">Slogan</label>
                    <input id="shop_slogan" type="text" name="shop_slogan" maxlength="120" value="<?= $val('shop_slogan', 'Votre style, votre élégance.') ?>"></div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="color_primary">Couleur principale</label>
                    <input id="color_primary" type="color" name="color_primary" value="<?= $val('color_primary', '#511F32') ?>"></div>
                <div class="field"><label for="color_secondary">Couleur secondaire (fond)</label>
                    <input id="color_secondary" type="color" name="color_secondary" value="<?= $val('color_secondary', '#F7F0E7') ?>"></div>
                <div class="field"><label for="color_accent">Couleur d'accent (doré)</label>
                    <input id="color_accent" type="color" name="color_accent" value="<?= $val('color_accent', '#C6A56A') ?>"></div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="logo">Logo</label>
                    <input id="logo" type="file" name="logo" accept="image/jpeg,image/png,image/webp">
                    <?php if (!empty($settings['logo'])): ?>
                        <img src="<?= e(product_image($settings['logo'])) ?>" alt="Logo" style="height:48px;margin-top:8px">
                    <?php endif; ?>
                </div>
                <div class="field"><label for="hero_image">Image de bannière (accueil)</label>
                    <input id="hero_image" type="file" name="hero_image" accept="image/jpeg,image/png,image/webp">
                    <?php if (!empty($settings['hero_image'])): ?>
                        <img src="<?= e(product_image($settings['hero_image'])) ?>" alt="Bannière" style="height:48px;margin-top:8px;border-radius:4px">
                    <?php endif; ?>
                </div>
            </div>
            <div class="form-grid">
                <div class="field"><label for="hero_badge">Étiquette bannière</label>
                    <input id="hero_badge" type="text" name="hero_badge" maxlength="60" value="<?= $val('hero_badge', 'Nouvelle collection') ?>"></div>
                <div class="field"><label for="hero_title">Titre bannière</label>
                    <input id="hero_title" type="text" name="hero_title" maxlength="120" value="<?= $val('hero_title', "L'élégance qui vous ressemble") ?>"></div>
            </div>
            <div class="field"><label for="hero_text">Texte bannière</label>
                <textarea id="hero_text" name="hero_text" rows="2" maxlength="400"><?= $val('hero_text', 'Des pièces choisies avec soin pour la femme, l\'homme et l\'enfant.') ?></textarea></div>
            <div class="field"><label for="about_text">Présentation de la boutique</label>
                <textarea id="about_text" name="about_text" rows="4"><?= $val('about_text') ?></textarea></div>
            <button class="btn btn--primary" type="submit">Enregistrer l'identité</button>
        </form>
    </div>
</div>

<div class="panel" id="contact">
    <div class="panel__head"><h2>Coordonnées &amp; réseaux sociaux</h2></div>
    <div class="panel__body">
        <form method="post" action="<?= admin_url('parametres.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="contact">
            <div class="form-grid">
                <div class="field"><label for="phone">Téléphone</label>
                    <input id="phone" type="tel" name="phone" maxlength="30" value="<?= $val('phone') ?>" placeholder="+226 70 00 00 00"></div>
                <div class="field"><label for="whatsapp">WhatsApp (avec indicatif)</label>
                    <input id="whatsapp" type="tel" name="whatsapp" maxlength="30" value="<?= $val('whatsapp') ?>" placeholder="+22670000000"></div>
                <div class="field"><label for="email">E-mail</label>
                    <input id="email" type="email" name="email" maxlength="180" value="<?= $val('email') ?>"></div>
                <div class="field"><label for="opening_hours">Horaires</label>
                    <input id="opening_hours" type="text" name="opening_hours" maxlength="120" value="<?= $val('opening_hours', 'Lundi au samedi, 9h à 19h') ?>"></div>
            </div>
            <div class="field"><label for="shop_address">Adresse</label>
                <input id="shop_address" type="text" name="shop_address" maxlength="200" value="<?= $val('shop_address', 'Ouagadougou, Burkina Faso') ?>"></div>
            <div class="form-grid">
                <div class="field"><label for="facebook">Facebook (URL)</label>
                    <input id="facebook" type="url" name="facebook" maxlength="200" value="<?= $val('facebook') ?>"></div>
                <div class="field"><label for="instagram">Instagram (URL)</label>
                    <input id="instagram" type="url" name="instagram" maxlength="200" value="<?= $val('instagram') ?>"></div>
                <div class="field"><label for="tiktok">TikTok (URL)</label>
                    <input id="tiktok" type="url" name="tiktok" maxlength="200" value="<?= $val('tiktok') ?>"></div>
                <div class="field"><label for="ifu">Numéro IFU / RCCM (factures)</label>
                    <input id="ifu" type="text" name="ifu" maxlength="60" value="<?= $val('ifu') ?>"></div>
            </div>
            <button class="btn btn--primary" type="submit">Enregistrer les coordonnées</button>
        </form>
    </div>
</div>

<div class="panel" id="payments">
    <div class="panel__head"><h2>Mobile Money</h2></div>
    <div class="panel__body">
        <form method="post" action="<?= admin_url('parametres.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="payments">
            <div class="form-grid">
                <div class="field"><label for="orange_money_number">Numéro marchand Orange Money</label>
                    <input id="orange_money_number" type="text" name="orange_money_number" maxlength="30" value="<?= $val('orange_money_number') ?>"></div>
                <div class="field"><label for="orange_money_name">Nom du compte Orange Money</label>
                    <input id="orange_money_name" type="text" name="orange_money_name" maxlength="120" value="<?= $val('orange_money_name') ?>"></div>
                <div class="field"><label for="moov_money_number">Numéro marchand Moov Money</label>
                    <input id="moov_money_number" type="text" name="moov_money_number" maxlength="30" value="<?= $val('moov_money_number') ?>"></div>
                <div class="field"><label for="moov_money_name">Nom du compte Moov Money</label>
                    <input id="moov_money_name" type="text" name="moov_money_name" maxlength="120" value="<?= $val('moov_money_name') ?>"></div>
            </div>
            <div class="field"><label for="payment_instructions">Instructions de paiement affichées au client</label>
                <textarea id="payment_instructions" name="payment_instructions" rows="3"><?= $val('payment_instructions', 'Envoyez le montant exact au numéro marchand, puis saisissez la référence de transaction reçue par SMS.') ?></textarea></div>
            <p class="hint">Ces numéros sont affichés au client après commande. Aucun paiement n'est validé automatiquement : vous confirmez chaque transaction.</p>
            <button class="btn btn--primary" type="submit">Enregistrer les coordonnées de paiement</button>
        </form>
    </div>
</div>

<div class="panel" id="delivery">
    <div class="panel__head">
        <h2>Livraison</h2>
        <a class="btn btn--ghost btn--sm" href="<?= admin_url('livraisons.php') ?>">Gérer les zones</a>
    </div>
    <div class="panel__body">
        <form method="post" action="<?= admin_url('parametres.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="delivery">
            <div class="form-grid">
                <div class="field"><label for="default_delivery_fee">Frais par défaut (FCFA)</label>
                    <input id="default_delivery_fee" type="number" name="default_delivery_fee" min="0" step="100" value="<?= $val('default_delivery_fee', '1000') ?>"></div>
                <div class="field"><label for="delivery_notice">Bandeau livraison</label>
                    <input id="delivery_notice" type="text" name="delivery_notice" maxlength="150" value="<?= $val('delivery_notice', 'Livraison à Ouagadougou et dans tout le Burkina Faso') ?>"></div>
            </div>
            <div class="field"><label for="delivery_info">Informations de livraison</label>
                <textarea id="delivery_info" name="delivery_info" rows="3"><?= $val('delivery_info') ?></textarea></div>
            <div class="field"><label for="return_policy">Politique d'échange / retour</label>
                <input id="return_policy" type="text" name="return_policy" maxlength="200" value="<?= $val('return_policy', 'Échange sous 48h si article non porté') ?>"></div>
            <button class="btn btn--primary" type="submit">Enregistrer la livraison</button>
        </form>
    </div>
</div>

<div class="panel" id="seo">
    <div class="panel__head"><h2>Référencement (SEO)</h2></div>
    <div class="panel__body">
        <form method="post" action="<?= admin_url('parametres.php') ?>">
            <?= csrf_field() ?>
            <input type="hidden" name="action" value="seo">
            <div class="field"><label for="meta_description">Description par défaut du site</label>
                <textarea id="meta_description" name="meta_description" rows="2" maxlength="300"><?= $val('meta_description') ?></textarea></div>
            <div class="field"><label for="keywords">Mots-clés</label>
                <input id="keywords" type="text" name="keywords" maxlength="255" value="<?= $val('keywords') ?>"></div>
            <button class="btn btn--primary" type="submit">Enregistrer le SEO</button>
        </form>
    </div>
</div>

<div class="panel" id="equipe">
    <div class="panel__head"><h2>Équipe &amp; sécurité du compte</h2></div>
    <div class="panel__body">
        <div class="table-wrap" style="margin-bottom:18px">
            <table class="data">
                <thead><tr><th>Nom</th><th>E-mail</th><th>Rôle</th><th>Dernière connexion</th></tr></thead>
                <tbody>
                <?php foreach ($admins as $item): ?>
                    <tr>
                        <td><?= e($item['full_name']) ?></td>
                        <td class="small"><?= e($item['email']) ?></td>
                        <td class="small"><?= $item['role'] === 'super_admin' ? 'Super administrateur' : 'Gestionnaire' ?></td>
                        <td class="small muted"><?= e($item['last_login_at'] ? fr_datetime($item['last_login_at']) : 'Jamais') ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <div class="split">
            <div>
                <h3>Changer mon mot de passe</h3>
                <form method="post" action="<?= admin_url('parametres.php') ?>" style="max-width:420px">
                    <?= csrf_field() ?>
                    <input type="hidden" name="action" value="password">
                    <div class="field"><label for="current_password">Mot de passe actuel</label>
                        <input id="current_password" type="password" name="current_password" required></div>
                    <div class="field"><label for="new_password">Nouveau mot de passe</label>
                        <input id="new_password" type="password" name="new_password" required minlength="8"></div>
                    <div class="field"><label for="new_password_confirm">Confirmer</label>
                        <input id="new_password_confirm" type="password" name="new_password_confirm" required minlength="8"></div>
                    <button class="btn btn--primary btn--sm" type="submit">Modifier</button>
                </form>
            </div>

            <?php if (($GLOBALS['admin_role'] ?? '') === 'super_admin' || \App\Services\Auth::admin()['role'] === 'super_admin'): ?>
                <div>
                    <h3>Ajouter un administrateur</h3>
                    <form method="post" action="<?= admin_url('parametres.php') ?>" style="max-width:420px">
                        <?= csrf_field() ?>
                        <input type="hidden" name="action" value="admin_create">
                        <div class="field"><label for="full_name">Nom complet</label>
                            <input id="full_name" type="text" name="full_name" required maxlength="120"></div>
                        <div class="field"><label for="admin_email">E-mail</label>
                            <input id="admin_email" type="email" name="email" required maxlength="180"></div>
                        <div class="field"><label for="admin_password">Mot de passe provisoire</label>
                            <input id="admin_password" type="password" name="password" required minlength="8"></div>
                        <div class="field"><label for="role">Rôle</label>
                            <select id="role" name="role">
                                <option value="manager">Gestionnaire</option>
                                <option value="super_admin">Super administrateur</option>
                            </select></div>
                        <button class="btn btn--primary btn--sm" type="submit">Créer le compte</button>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>
