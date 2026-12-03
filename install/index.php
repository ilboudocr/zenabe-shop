<?php
/**
 * ZENABE SHOP — Programme d'installation
 * ---------------------------------------------------------------
 * 1. Vérifie les prérequis serveur
 * 2. Enregistre la configuration de la base de données
 * 3. Importe le schéma et les données initiales
 * 4. Crée le compte administrateur
 *
 * IMPORTANT : supprimez ce dossier /install après l'installation.
 */
declare(strict_types=1);
session_start();

$basePath = dirname(__DIR__);
$configFile = $basePath . '/config/config.php';
$lockFile = $basePath . '/storage/installed.lock';
$step = (int) ($_GET['step'] ?? 1);
$errors = [];
$success = null;

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function installed(): bool
{
    global $lockFile;
    return is_file($lockFile);
}

function checkRequirements(): array
{
    $checks = [
        ['PHP 8.0 ou supérieur', PHP_VERSION_ID >= 80000, PHP_VERSION],
        ['Extension PDO MySQL', extension_loaded('pdo_mysql'), extension_loaded('pdo_mysql') ? 'active' : 'manquante'],
        ['Extension mbstring', extension_loaded('mbstring'), extension_loaded('mbstring') ? 'active' : 'manquante'],
        ['Extension GD (images)', extension_loaded('gd'), extension_loaded('gd') ? 'active' : 'facultatif'],
        ['Extension cURL (notifications)', extension_loaded('curl'), extension_loaded('curl') ? 'active' : 'facultatif'],
        ['Dossier /config accessible en écriture', is_writable(dirname(__DIR__) . '/config'), ''],
        ['Dossier /storage accessible en écriture', is_writable(dirname(__DIR__) . '/storage'), ''],
        ['Dossier /storage/uploads accessible en écriture', is_writable(dirname(__DIR__) . '/storage/uploads'), ''],
    ];
    return $checks;
}

function writeConfig(array $db, string $appUrl): bool
{
    global $configFile;
    $template = is_file($configFile) ? null : dirname(__DIR__) . '/config/config.sample.php';
    $config = [
        'app' => [
            'name' => 'ZENABE SHOP', 'url' => rtrim($appUrl, '/'), 'env' => 'production', 'debug' => false,
            'timezone' => 'Africa/Ouagadougou', 'locale' => 'fr_FR', 'currency' => 'FCFA', 'items_per_page' => 12,
        ],
        'db' => $db + ['charset' => 'utf8mb4'],
        'security' => [
            'session_name' => 'zenabe_session', 'session_lifetime' => 7200, 'max_login_attempts' => 5,
            'lockout_minutes' => 15, 'upload_max_bytes' => 3145728,
            'upload_mime' => ['image/jpeg', 'image/png', 'image/webp'], 'force_https' => str_starts_with($appUrl, 'https://'),
        ],
        'mail' => ['enabled' => false, 'transport' => 'smtp', 'host' => '', 'port' => 587, 'username' => '',
            'password' => '', 'encryption' => 'tls', 'from_email' => 'no-reply@zenabe.shop', 'from_name' => 'ZENABE SHOP'],
        'whatsapp' => ['enabled' => false, 'provider' => '', 'api_url' => '', 'token' => '', 'phone_id' => ''],
    ];
    $content = "<?php\n/**\n * ZENABE SHOP — configuration générée par l'installateur le "
        . date('d/m/Y H:i') . "\n * Ne pas versionner ce fichier.\n */\nreturn "
        . var_export($config, true) . ";\n";
    return (bool) @file_put_contents($configFile, $content);
}

function runSqlFile(PDO $pdo, string $file): void
{
    $sql = (string) file_get_contents($file);
    $pdo->exec($sql);
}

// -----------------------------------------------------------------
// Traitements
// -----------------------------------------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && !installed()) {
    $token = (string) ($_POST['_token'] ?? '');
    if (!hash_equals((string) ($_SESSION['install_token'] ?? ''), $token)) {
        $errors[] = 'Session expirée, merci de recharger la page.';
    } else {
        $host = trim((string) ($_POST['db_host'] ?? 'localhost'));
        $port = (int) ($_POST['db_port'] ?? 3306);
        $name = trim((string) ($_POST['db_name'] ?? ''));
        $user = trim((string) ($_POST['db_user'] ?? ''));
        $pass = (string) ($_POST['db_password'] ?? '');
        $appUrl = trim((string) ($_POST['app_url'] ?? ''));
        $adminName = trim((string) ($_POST['admin_name'] ?? ''));
        $adminEmail = strtolower(trim((string) ($_POST['admin_email'] ?? '')));
        $adminPass = (string) ($_POST['admin_password'] ?? '');

        if ($name === '' || $user === '') {
            $errors[] = 'Le nom de la base et l\'utilisateur sont obligatoires.';
        }
        if (!filter_var($appUrl, FILTER_VALIDATE_URL)) {
            $errors[] = 'L\'adresse du site est invalide (ex : https://shop.zenabe.bf).';
        }
        if ($adminName === '' || !filter_var($adminEmail, FILTER_VALIDATE_EMAIL)) {
            $errors[] = 'Le nom et l\'adresse e-mail de l\'administrateur sont obligatoires.';
        }
        if (mb_strlen($adminPass) < 10) {
            $errors[] = 'Le mot de passe administrateur doit contenir au moins 10 caractères.';
        }

        if (!$errors) {
            try {
                $dsn = sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $host, $port, $name);
                $pdo = new PDO($dsn, $user, $pass, [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                ]);

                runSqlFile($pdo, $basePath . '/database/schema.sql');
                runSqlFile($pdo, $basePath . '/database/seed.sql');

                $stmt = $pdo->prepare('SELECT id FROM admins WHERE email = ?');
                $stmt->execute([$adminEmail]);
                if ($stmt->fetch()) {
                    $pdo->prepare('UPDATE admins SET password_hash = ?, full_name = ?, role = "super_admin", is_active = 1 WHERE email = ?')
                        ->execute([password_hash($adminPass, PASSWORD_DEFAULT), $adminName, $adminEmail]);
                } else {
                    $pdo->prepare('INSERT INTO admins (full_name, email, password_hash, role, is_active) VALUES (?, ?, ?, "super_admin", 1)')
                        ->execute([$adminName, $adminEmail, password_hash($adminPass, PASSWORD_DEFAULT)]);
                }

                if (!writeConfig(['host' => $host, 'port' => $port, 'name' => $name, 'user' => $user, 'password' => $pass], $appUrl)) {
                    throw new RuntimeException('Impossible d\'écrire config/config.php (vérifiez les permissions).');
                }

                @file_put_contents($lockFile, 'Installation terminée le ' . date('c') . PHP_EOL);
                @chmod($lockFile, 0644);
                $_SESSION['install_done'] = true;
                header('Location: index.php?step=3');
                exit;
            } catch (Throwable $e) {
                $errors[] = 'Échec de l\'installation : ' . $e->getMessage();
            }
        }
    }
}

if (empty($_SESSION['install_token'])) {
    $_SESSION['install_token'] = bin2hex(random_bytes(32));
}
$checks = checkRequirements();
$ready = !in_array(false, array_column(array_filter($checks, static fn ($c) => $c[0] !== 'Extension GD (images)'
    && $c[0] !== 'Extension cURL (notifications)'), 1), true);
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Installation — ZENABE SHOP</title>
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; font-family: -apple-system, "Segoe UI", Roboto, sans-serif; background: #3B1524; color: #292326; padding: 30px 16px; }
        .card { max-width: 720px; margin: 0 auto; background: #fff; border-radius: 12px; padding: 32px; box-shadow: 0 30px 60px -30px rgba(0,0,0,.5); }
        h1 { font-family: Georgia, serif; color: #511F32; margin: 0 0 4px; font-size: 1.6rem; letter-spacing: .06em; }
        .sub { color: #7A6E71; margin: 0 0 24px; font-size: .9rem; }
        h2 { font-family: Georgia, serif; color: #511F32; font-size: 1.1rem; margin: 24px 0 10px; }
        label { display: block; font-size: .74rem; font-weight: 700; text-transform: uppercase; letter-spacing: .06em; color: #511F32; margin: 12px 0 4px; }
        input { width: 100%; padding: 10px 12px; border: 1px solid #E3D8CA; border-radius: 5px; font-size: .95rem; }
        .grid { display: grid; grid-template-columns: 1fr 1fr; gap: 0 14px; }
        .btn { display: inline-block; margin-top: 22px; background: #511F32; color: #fff; border: 0; border-radius: 5px; padding: 12px 22px; font-size: .95rem; font-weight: 600; cursor: pointer; }
        table { width: 100%; border-collapse: collapse; font-size: .88rem; }
        td { padding: 8px 4px; border-bottom: 1px solid #EFE7DC; }
        .ok { color: #2F6B4F; font-weight: 700; }
        .ko { color: #9B2C3A; font-weight: 700; }
        .alert { padding: 12px 16px; border-radius: 6px; border-left: 3px solid #9B2C3A; background: #FBEDEF; color: #7C2430; margin-bottom: 14px; font-size: .88rem; }
        .alert--ok { border-color: #2F6B4F; background: #EDF6F0; color: #22513B; }
        code { background: #F7F0E7; padding: 2px 6px; border-radius: 3px; }
        .hint { font-size: .8rem; color: #7A6E71; }
        a { color: #511F32; }
    </style>
</head>
<body>
<div class="card">
    <h1>ZENABE SHOP</h1>
    <p class="sub">Programme d'installation · IBELEC</p>

    <?php if (installed()): ?>
        <div class="alert alert--ok">
            L'installation a déjà été effectuée. Pour des raisons de sécurité, ce programme est verrouillé.
        </div>
        <p>Connectez-vous à l'administration : <a href="../admin/login.php">/admin/login.php</a></p>
        <p class="hint">Supprimez le dossier <code>install/</code> de votre serveur.</p>

    <?php elseif (isset($_GET['step']) && $_GET['step'] === '3'): ?>
        <div class="alert alert--ok"><strong>Installation terminée avec succès.</strong></div>
        <ol>
            <li><strong>Supprimez immédiatement le dossier <code>install/</code></strong> du serveur.</li>
            <li>Vérifiez que <code>config/config.php</code> n'est pas accessible depuis le navigateur.</li>
            <li>Activez le HTTPS et décommentez la règle de redirection dans <code>public/.htaccess</code>.</li>
            <li>Connectez-vous à l'administration et renseignez vos coordonnées, zones de livraison et produits.</li>
        </ol>
        <p><a class="btn" href="../admin/login.php">Accéder à l'administration</a></p>

    <?php else: ?>
        <h2>1. Vérification du serveur</h2>
        <table>
            <?php foreach ($checks as $check): ?>
                <tr>
                    <td><?= h($check[0]) ?></td>
                    <td style="text-align:right">
                        <span class="<?= $check[1] ? 'ok' : 'ko' ?>"><?= $check[1] ? 'OK' : 'À corriger' ?></span>
                        <?php if ($check[2] !== ''): ?><br><span class="hint"><?= h($check[2]) ?></span><?php endif; ?>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <?php if (!$ready): ?>
            <div class="alert" style="margin-top:16px">
                Corrigez les points signalés avant de poursuivre (droits d'écriture sur les dossiers, extensions PHP).
            </div>
        <?php endif; ?>

        <?php foreach ($errors as $error): ?>
            <div class="alert"><?= h($error) ?></div>
        <?php endforeach; ?>

        <form method="post" action="index.php?step=2">
            <input type="hidden" name="_token" value="<?= h($_SESSION['install_token']) ?>">

            <h2>2. Base de données MySQL</h2>
            <div class="grid">
                <div><label for="db_host">Serveur</label><input id="db_host" name="db_host" value="<?= h($_POST['db_host'] ?? 'localhost') ?>" required></div>
                <div><label for="db_port">Port</label><input id="db_port" name="db_port" value="<?= h($_POST['db_port'] ?? '3306') ?>" required></div>
                <div><label for="db_name">Nom de la base</label><input id="db_name" name="db_name" value="<?= h($_POST['db_name'] ?? 'zenabe_shop') ?>" required></div>
                <div><label for="db_user">Utilisateur</label><input id="db_user" name="db_user" value="<?= h($_POST['db_user'] ?? '') ?>" required></div>
                <div style="grid-column:1/-1"><label for="db_password">Mot de passe</label><input id="db_password" name="db_password" type="password" value=""></div>
            </div>
            <p class="hint">La base doit exister et être vide. Le schéma et les données de configuration seront importés.</p>

            <h2>3. Adresse du site</h2>
            <label for="app_url">URL publique (sans slash final)</label>
            <input id="app_url" name="app_url" value="<?= h($_POST['app_url'] ?? 'https://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')) ?>" required>

            <h2>4. Compte administrateur</h2>
            <div class="grid">
                <div><label for="admin_name">Nom complet</label><input id="admin_name" name="admin_name" value="<?= h($_POST['admin_name'] ?? '') ?>" required></div>
                <div><label for="admin_email">E-mail</label><input id="admin_email" name="admin_email" type="email" value="<?= h($_POST['admin_email'] ?? '') ?>" required></div>
                <div style="grid-column:1/-1"><label for="admin_password">Mot de passe (10 caractères minimum)</label>
                    <input id="admin_password" name="admin_password" type="password" minlength="10" required></div>
            </div>

            <button class="btn" type="submit" <?= $ready ? '' : 'disabled' ?>>Installer ZENABE SHOP</button>
        </form>
        <p class="hint" style="margin-top:18px">Aucun identifiant n'est prédéfini : c'est vous qui choisissez le compte administrateur.</p>
    <?php endif; ?>
</div>
</body>
</html>
