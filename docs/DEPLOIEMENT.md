# Guide de déploiement en ligne — ZENABE SHOP

Ce document couvre la mise en ligne sur un hébergement mutualisé classique
(cPanel, PHP + MySQL), puis les vérifications post-déploiement.

---

## 1. Choisir la racine web

Deux configurations sont possibles. **La première est recommandée.**

### Option A — DocumentRoot sur `/public` (recommandé, plus sûr)

Le serveur ne voit que `public/`. Les dossiers `config`, `storage`, `app`, `database`
deviennent totalement inaccessibles depuis le navigateur.

- VPS / serveur dédié : `DocumentRoot /var/www/zenabe-shop/public`
- cPanel : pointer le domaine sur `public/` (ou utiliser « Domains › Document Root »)

L'administration (`/admin`) doit alors rester accessible. Trois solutions :

1. **Alias Apache** (VPS) :
   ```apache
   Alias /admin /var/www/zenabe-shop/admin
   <Directory /var/www/zenabe-shop/admin>
       AllowOverride All
       Require all granted
   </Directory>
   ```
2. **Sous-domaine** `admin.zenabe.bf` pointant sur le dossier `admin/`.
3. **Copie** du dossier `admin/` dans `public/admin/` (simple, mais deux emplacements à maintenir).

### Option B — DocumentRoot sur la racine du projet

Pour les hébergements mutualisés où l'on ne peut pas changer la racine web :
téléverser tout le projet dans `public_html`. Le fichier `.htaccess` racine fourni :

- interdit l'accès à `app`, `config`, `database`, `includes`, `storage`, `tests`, `docs` ;
- sert `public/` comme racine réelle ;
- laisse `/admin` et `/install` accessibles.

C'est la configuration utilisée par défaut par `router.php` en local.

---

## 2. Préparer l'hébergement

1. Créer un **domaine ou sous-domaine** (ex. `shop.zenabe.bf`) dans cPanel.
2. Activer **HTTPS** (Let's Encrypt / AutoSSL) et forcer la redirection.
3. Créer une **base MySQL** et un **utilisateur dédié** (jamais `root`).
   Noter : hôte, nom de base, utilisateur, mot de passe.
4. Vérifier la version de PHP dans cPanel : **8.0 minimum**, 8.2 recommandé.
5. Activer les extensions `pdo_mysql`, `mbstring`, `gd`, `curl`.

---

## 3. Téléverser les fichiers

### Méthode FTP / Gestionnaire de fichiers

1. Compresser le projet en `.zip`.
2. Téléverser dans le dossier du domaine.
3. Extraire sur le serveur.
4. Placer les fichiers selon l'option choisie (A ou B, voir section 1).

### Méthode Git (VPS)

```bash
cd /var/www
git clone <votre-depot> zenabe-shop
cd zenabe-shop
composer install   # non requis : aucune dépendance PHP externe
```

---

## 4. Permissions

```bash
# Propriétaire : utilisateur du serveur web (souvent www-data ou le compte cPanel)
find . -type d -exec chmod 755 {} \;
find . -type f -exec chmod 644 {} \;

# Dossiers qui doivent être inscriptibles
chmod -R 775 storage config
chmod 775 storage/uploads storage/logs storage/backups
```

Ne jamais mettre `777` : cela permet à un autre compte du serveur de modifier vos fichiers.

---

## 5. Lancer l'installation

1. Ouvrir `https://shop.zenabe.bf/install/`.
2. Vérifier que tous les prérequis sont au vert.
3. Renseigner les accès MySQL, l'URL (`https://shop.zenabe.bf`) et le compte administrateur.
4. Valider.
5. **Supprimer immédiatement le dossier `install/`.**

Si le dossier ne peut pas être supprimé, le fichier `storage/installed.lock` bloque
automatiquement toute réinstallation.

---

## 6. Configuration de production

Dans `config/config.php` :

```php
'app' => [
    'url'   => 'https://shop.zenabe.bf',  // sans slash final
    'env'   => 'production',
    'debug' => false,                     // impératif en production
],
'security' => [
    'force_https' => true,
],
```

Vérifier également `storage/logs/php-error.log` : il ne doit contenir aucune erreur.

---

## 7. HTTPS et en-têtes

Le `.htaccess` de `public/` contient une règle de redirection HTTPS commentée.
Une fois le certificat actif, la décommenter :

```apache
RewriteCond %{HTTPS} !=on
RewriteRule ^ https://%{HTTP_HOST}%{REQUEST_URI} [L,R=301]
```

Les en-têtes de sécurité (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`,
`Content-Security-Policy`) sont envoyés par PHP et complétés par Apache.

---

## 8. Tâches planifiées (cron)

### Sauvegarde quotidienne

```cron
0 2 * * * /usr/bin/bash /var/www/zenabe-shop/scripts/backup.sh >> /var/www/zenabe-shop/storage/logs/backup.log 2>&1
```

### Nettoyage des tentatives de connexion

```cron
0 4 * * * /usr/bin/php -r 'require "/var/www/zenabe-shop/includes/bootstrap.php"; App\Services\Security::purgeOldAttempts(48);'
```

### Traitement de la file de notifications

```cron
*/10 * * * * /usr/bin/php -r 'require "/var/www/zenabe-shop/includes/bootstrap.php"; foreach (App\Services\Database::fetchAll("SELECT id FROM notifications WHERE status = \"pending\" LIMIT 20") as $n) { App\Services\NotificationService::dispatch((int) $n["id"]); }'
```

Sur cPanel, utiliser « Tâches Cron » avec les mêmes commandes (chemins absolus).

---

## 9. Configuration Nginx (si Apache n'est pas disponible)

```nginx
server {
    listen 443 ssl http2;
    server_name shop.zenabe.bf;
    root /var/www/zenabe-shop/public;
    index index.php;

    ssl_certificate     /etc/letsencrypt/live/shop.zenabe.bf/fullchain.pem;
    ssl_certificate_key /etc/letsencrypt/live/shop.zenabe.bf/privkey.pem;

    add_header X-Content-Type-Options nosniff;
    add_header X-Frame-Options SAMEORIGIN;
    add_header Referrer-Policy strict-origin-when-cross-origin;

    location / { try_files $uri $uri/ /index.php?$query_string; }

    location /admin/ {
        alias /var/www/zenabe-shop/admin/;
        index index.php;
        location ~ \.php$ {
            include snippets/fastcgi-php.conf;
            fastcgi_pass unix:/run/php/php8.2-fpm.sock;
        }
    }

    location ~ \.php$ {
        include snippets/fastcgi-php.conf;
        fastcgi_pass unix:/run/php/php8.2-fpm.sock;
    }

    # Dossiers privés
    location ~ ^/(config|storage|app|database|includes|tests|docs)/ { deny all; }

    # Cache des médias
    location ~* \.(jpg|jpeg|png|webp|svg|css|js)$ {
        expires 30d;
        add_header Cache-Control "public, immutable";
    }
}

server {
    listen 80;
    server_name shop.zenabe.bf;
    return 301 https://$host$request_uri;
}
```

---

## 10. Vérifications après mise en ligne

- [ ] `https://shop.zenabe.bf/` s'affiche en HTTPS, sans avertissement
- [ ] `https://shop.zenabe.bf/config/config.php` renvoie **403** ou **404**
- [ ] `https://shop.zenabe.bf/storage/logs/` renvoie **403**
- [ ] `https://shop.zenabe.bf/admin/login.php` s'affiche
- [ ] `https://shop.zenabe.bf/admin/index.php` redirige vers la connexion si non connecté
- [ ] Une commande test complète fonctionne (produit → panier → commande → confirmation)
- [ ] Les notifications affichent `skipped` avec la raison tant que SMTP/WhatsApp n'est pas configuré
- [ ] `sitemap.php` et `robots.txt` répondent
- [ ] La sauvegarde cron s'exécute (`storage/backups` contient un fichier récent)
- [ ] Le dossier `install/` n'existe plus
- [ ] `app.debug` est à `false`

---

## 11. Mise à jour de l'application

1. Sauvegarder la base et les fichiers (`scripts/backup.sh`).
2. Téléverser les nouveaux fichiers (ne pas écraser `config/config.php` ni `storage/`).
3. Si le schéma change : importer uniquement les nouvelles instructions SQL.
4. Vider le cache navigateur (les fichiers CSS/JS portent un paramètre de version).
5. Relancer `php tests/run.php` sur l'environnement de recette.

---

## 12. Erreurs fréquentes en production

| Symptôme | Cause | Solution |
|---|---|---|
| Erreur 500 à l'accueil | `config/config.php` absent ou incorrect | Vérifier les identifiants, consulter `storage/logs/php-error.log` |
| Boucle de redirection | HTTPS forcé sans certificat valide | Désactiver `force_https` le temps de l'installation |
| CSS/JS non chargés | `app.url` erroné | Corriger l'URL, sans slash final |
| Impossible de téléverser une image | Dossier non inscriptible ou limite PHP | `chmod 775 storage/uploads`, augmenter `upload_max_filesize` |
| Session perdue à chaque clic | Cookie de session mal configuré | Vérifier le domaine, `session.cookie_path` |
| Emails non envoyés | Aucun transport configuré | Renseigner la section `mail` de `config/config.php` |
