<?php
use App\Models\Category;
$shopName = setting('shop_name', 'ZENABE SHOP');
$categories = Category::all();
$socials = array_filter([
    'Facebook' => setting('facebook', ''),
    'Instagram' => setting('instagram', ''),
    'TikTok' => setting('tiktok', ''),
]);
?>
</main>

<footer class="site-footer">
    <div class="container">
        <div class="footer-grid">
            <div class="footer-brand">
                <span class="brand__name" style="font-family:var(--font-display);font-size:1.3rem;letter-spacing:.12em"><?= e($shopName) ?></span>
                <p style="margin-top:12px;max-width:32ch"><?= e(setting('shop_slogan', 'Votre style, votre élégance.')) ?></p>
                <p style="font-size:.82rem"><?= e(setting('shop_address', 'Ouagadougou, Burkina Faso')) ?></p>
                <div class="social-row">
                    <?php if ($socials): foreach ($socials as $label => $link): ?>
                        <a href="<?= e($link) ?>" target="_blank" rel="noopener" aria-label="<?= e($label) ?>">
                            <svg viewBox="0 0 24 24"><path d="M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20Zm1 15h-2v-5H9V10h2V8.5C11 6.6 12 6 13.7 6H15v2h-1c-.7 0-1 .3-1 1v1h2l-.3 2H13v5Z"/></svg>
                        </a>
                    <?php endforeach; endif; ?>
                </div>
            </div>
            <div>
                <h4>Boutique</h4>
                <ul>
                    <?php foreach (array_slice($categories, 0, 5) as $category): ?>
                        <li><a href="<?= url('categorie.php?slug=' . urlencode($category['slug'])) ?>"><?= e($category['name']) ?></a></li>
                    <?php endforeach; ?>
                    <li><a href="<?= url('produits.php?new=1') ?>">Nouveautés</a></li>
                    <li><a href="<?= url('produits.php?sale=1') ?>">Promotions</a></li>
                </ul>
            </div>
            <div>
                <h4>Mon compte</h4>
                <ul>
                    <li><a href="<?= url('compte.php') ?>">Se connecter</a></li>
                    <li><a href="<?= url('compte.php?action=inscription') ?>">Créer un compte</a></li>
                    <li><a href="<?= url('compte.php?action=commandes') ?>">Mes commandes</a></li>
                    <li><a href="<?= url('suivi.php') ?>">Suivre une commande</a></li>
                    <li><a href="<?= url('panier.php') ?>">Mon panier</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    <?php if ($phone = setting('phone', '')): ?>
                        <li><a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($wa = setting('whatsapp', '')): ?>
                        <li><a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $wa)) ?>" target="_blank" rel="noopener">WhatsApp</a></li>
                    <?php endif; ?>
                    <?php if ($email = setting('email', '')): ?>
                        <li><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                    <?php endif; ?>
                    <li><?= e(setting('shop_address', 'Ouagadougou, Burkina Faso')) ?></li>
                    <li><a href="<?= url('contact.php') ?>">Formulaire de contact</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <span>© <?= date('Y') ?> <?= e($shopName) ?> — Tous droits réservés.</span>
            <span>Site conçu et réalisé par <a href="https://www.ibelec.tech" target="_blank" rel="noopener">IBELEC</a> — Ouagadougou</span>
        </div>
    </div>
</footer>

<script src="<?= asset('assets/js/app.js') ?>" defer></script>
</body>
</html>
