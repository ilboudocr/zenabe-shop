<?php
/** @var array $errors */
?>
<section class="page-head">
    <div class="container">
        <nav class="breadcrumb"><a href="<?= url() ?>">Accueil</a><span>/</span>Contact</nav>
        <h1 style="margin:0">Nous contacter</h1>
    </div>
</section>

<section class="section" style="padding-top:34px">
    <div class="container">
        <div style="display:grid;gap:28px;grid-template-columns:1fr" class="contact-grid">
            <div>
                <h2 style="font-size:1.3rem">Écrivez-nous</h2>
                <form method="post" action="<?= url('contact.php') ?>" style="max-width:560px">
                    <?= csrf_field() ?>
                    <div class="form-grid">
                        <div class="field"><label for="name">Nom complet *</label>
                            <input id="name" type="text" name="name" required maxlength="120" value="<?= e(old('name')) ?>"><?= error_for($errors, 'name') ?></div>
                        <div class="field"><label for="phone">Téléphone *</label>
                            <input id="phone" type="tel" name="phone" required maxlength="30" value="<?= e(old('phone')) ?>"><?= error_for($errors, 'phone') ?></div>
                    </div>
                    <div class="field"><label for="email">E-mail</label>
                        <input id="email" type="email" name="email" maxlength="180" value="<?= e(old('email')) ?>"><?= error_for($errors, 'email') ?></div>
                    <div class="field"><label for="subject">Sujet</label>
                        <input id="subject" type="text" name="subject" maxlength="150" value="<?= e(old('subject')) ?>"></div>
                    <div class="field"><label for="message">Message *</label>
                        <textarea id="message" name="message" required maxlength="1500"><?= e(old('message')) ?></textarea><?= error_for($errors, 'message') ?></div>
                    <button class="btn btn--primary" type="submit">Envoyer le message</button>
                </form>
            </div>
            <div class="filters">
                <h2 style="font-size:1.2rem">Informations</h2>
                <ul style="display:grid;gap:12px" class="small">
                    <?php if ($phone = setting('phone', '')): ?>
                        <li><strong>Téléphone</strong><br><a href="tel:<?= e(preg_replace('/\s+/', '', $phone)) ?>"><?= e($phone) ?></a></li>
                    <?php endif; ?>
                    <?php if ($wa = setting('whatsapp', '')): ?>
                        <li><strong>WhatsApp</strong><br><a href="https://wa.me/<?= e(preg_replace('/\D+/', '', $wa)) ?>" target="_blank" rel="noopener">Discuter avec la boutique</a></li>
                    <?php endif; ?>
                    <?php if ($email = setting('email', '')): ?>
                        <li><strong>E-mail</strong><br><a href="mailto:<?= e($email) ?>"><?= e($email) ?></a></li>
                    <?php endif; ?>
                    <li><strong>Adresse</strong><br><?= e(setting('shop_address', 'Ouagadougou, Burkina Faso')) ?></li>
                    <li><strong>Horaires</strong><br><?= e(setting('opening_hours', 'Lundi au samedi, 9h à 19h')) ?></li>
                </ul>
            </div>
        </div>
    </div>
</section>
<style>@media(min-width:900px){.contact-grid{grid-template-columns:1.4fr .9fr !important}}</style>
