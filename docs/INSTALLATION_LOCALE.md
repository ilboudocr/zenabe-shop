# Guide d'installation locale — ZENABE SHOP

Objectif : faire tourner la boutique complète sur un ordinateur, sans internet,
pour tester, former l'équipe ou préparer les contenus avant la mise en ligne.

---

## 1. Prérequis

| Élément | Version minimale |
|---|---|
| PHP | 8.0 (8.2 recommandé) |
| MySQL / MariaDB | 5.7 / 10.3 (8.0 / 10.6 recommandés) |
| Extensions PHP | `pdo_mysql`, `mbstring`, `gd`, `curl` (curl facultatif) |
| Apache | 2.4 avec `mod_rewrite` |
| Navigateur | Chrome, Firefox, Edge, Safari récents |

---

## 2. Installation avec XAMPP (Windows / macOS)

1. Télécharger XAMPP sur https://www.apachefriends.org et l'installer.
2. Démarrer **Apache** et **MySQL** depuis le panneau XAMPP.
3. Copier le dossier `zenabe-shop` dans :
   - Windows : `C:\xampp\htdocs\zenabe-shop`
   - macOS : `/Applications/XAMPP/htdocs/zenabe-shop`
4. Ouvrir http://localhost/phpmyadmin
5. Onglet **Bases de données** → créer `zenabe_shop` avec l'interclassement
   `utf8mb4_unicode_ci`.
6. Ouvrir http://localhost/zenabe-shop/install/
7. Renseigner :
   - Serveur : `localhost` · Port : `3306`
   - Base : `zenabe_shop` · Utilisateur : `root` · Mot de passe : *(vide par défaut sous XAMPP)*
   - URL du site : `http://localhost/zenabe-shop`
   - Compte administrateur : votre nom, votre e-mail, un mot de passe de 10 caractères minimum
8. Cliquer sur **Installer ZENABE SHOP**.
9. **Supprimer le dossier `install/`.**
10. Ouvrir http://localhost/zenabe-shop/ → la boutique s'affiche.
11. Ouvrir http://localhost/zenabe-shop/admin/login.php → connexion avec le compte créé.

---

## 3. Installation avec WAMP (Windows)

Identique à XAMPP ; le dossier web est `C:\wamp64\www\zenabe-shop`.
Utilisateur MySQL par défaut : `root`, mot de passe vide.

---

## 4. Installation avec LAMP (Linux)

```bash
sudo apt update
sudo apt install apache2 mysql-server php php-mysql php-mbstring php-gd php-curl

# Activer les modules Apache utiles
sudo a2enmod rewrite headers expires deflate
sudo systemctl restart apache2

# Copier le projet
sudo cp -r zenabe-shop /var/www/
sudo chown -R www-data:www-data /var/www/zenabe-shop

# Droits d'écriture nécessaires
sudo chmod -R 775 /var/www/zenabe-shop/storage /var/www/zenabe-shop/config

# Base de données
sudo mysql -e "CREATE DATABASE zenabe_shop CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"
sudo mysql -e "CREATE USER 'zenabe'@'localhost' IDENTIFIED BY 'MotDePasseFort!2026';"
sudo mysql -e "GRANT ALL PRIVILEGES ON zenabe_shop.* TO 'zenabe'@'localhost'; FLUSH PRIVILEGES;"

# Configuration Apache (racine web = /public)
sudo tee /etc/apache2/sites-available/zenabe.conf > /dev/null <<'CONF'
<VirtualHost *:80>
    ServerName zenabe.local
    DocumentRoot /var/www/zenabe-shop/public

    <Directory /var/www/zenabe-shop/public>
        AllowOverride All
        Require all granted
    </Directory>

    # L'administration reste accessible hors de la racine web
    Alias /admin /var/www/zenabe-shop/admin
    <Directory /var/www/zenabe-shop/admin>
        AllowOverride All
        Require all granted
    </Directory>

    ErrorLog ${APACHE_LOG_DIR}/zenabe-error.log
    CustomLog ${APACHE_LOG_DIR}/zenabe-access.log combined
</VirtualHost>
CONF

sudo a2ensite zenabe.conf
sudo a2dissite 000-default.conf
sudo systemctl reload apache2

# Résolution locale
echo "127.0.0.1 zenabe.local" | sudo tee -a /etc/hosts
```

Puis ouvrir http://zenabe.local/install/ et suivre les étapes.

---

## 5. Installation sans Apache (serveur PHP intégré)

Réservé au développement : le serveur intégré ne gère pas `.htaccess`.

```bash
cd zenabe-shop
php -S 127.0.0.1:8080 router.php
```

`router.php` reproduit les règles du `.htaccess` racine (dossiers privés interdits,
`/admin` servi depuis la racine, reste servi depuis `/public`).

---

## 6. Création manuelle de la base (si l'installateur n'est pas utilisé)

```bash
mysql -u zenabe -p zenabe_shop < database/schema.sql
mysql -u zenabe -p zenabe_shop < database/seed.sql
# Facultatif : jeu de démonstration
mysql -u zenabe -p zenabe_shop < database/demo.sql
```

Créer ensuite l'administrateur :

```bash
php -r '
require "includes/bootstrap.php";
App\Services\Database::insert("admins", [
  "full_name"     => "Administratrice ZENABE",
  "email"         => "vous@exemple.com",
  "password_hash" => password_hash("VotreMotDePasse2026!", PASSWORD_DEFAULT),
  "role"          => "super_admin",
  "is_active"     => 1,
]);
echo "Administrateur créé.\n";
'
```

---

## 7. Vérification après installation

```bash
php tests/run.php
BASE_URL=http://localhost/zenabe-shop bash tests/smoke.sh
```

Puis, dans le navigateur :

1. Accueil : bannière, catégories, nouveautés s'affichent.
2. Catalogue : filtres taille / couleur / prix fonctionnels.
3. Ajouter un produit au panier, commander avec « Paiement à la livraison ».
4. Administration : la commande apparaît dans *Commandes*, le stock a diminué.
5. *Stocks* : le mouvement de sortie est tracé.
6. Annuler la commande : le stock est restitué.

---

## 8. Problèmes fréquents

| Symptôme | Cause probable | Solution |
|---|---|---|
| Page blanche | Erreur PHP masquée | Passer `app.debug` à `true` dans `config/config.php` et consulter `storage/logs/app.log` |
| « Connexion à la base impossible » | Identifiants MySQL | Corriger `config/config.php` (section `db`) |
| Erreur 403 sur `/admin` | Droits du dossier | `chmod -R 755 admin/` |
| Images non affichées | `storage/uploads` non inscriptible | `chmod -R 775 storage/` |
| CSS absent | `app.url` incorrect | Mettre l'URL exacte sans slash final |
| « Configuration absente » | `config/config.php` manquant | Lancer `/install/` ou copier `config.sample.php` |
| Redirection HTTPS en boucle en local | `force_https` actif | Mettre `app.env` à `development` en local |

---

## 9. Comptes et identifiants

Aucun identifiant par défaut n'existe dans le code. Le compte administrateur est créé
**par vous** lors de l'installation. Conservez le mot de passe dans un gestionnaire de mots de passe,
jamais dans un fichier du projet.
