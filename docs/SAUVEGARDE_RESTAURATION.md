# Procédures de sauvegarde et de restauration — ZENABE SHOP

Une boutique en ligne contient deux patrimoines : **la base de données** (commandes, clients,
produits, stocks) et **les images téléversées**. Les deux doivent être sauvegardés.

---

## 1. Ce qu'il faut sauvegarder

| Élément | Emplacement | Fréquence recommandée |
|---|---|---|
| Base de données | MySQL `zenabe_shop` | quotidienne |
| Images produits / logo / bannière | `storage/uploads/` | quotidienne |
| Configuration | `config/config.php` | à chaque modification |
| Code source | dépôt Git ou archive | à chaque mise à jour |

**Ne jamais placer une sauvegarde dans un dossier accessible depuis le web.**
`storage/backups/` est protégé par `.htaccess`, mais l'idéal est de copier les archives
sur un support externe (disque, Google Drive, autre serveur).

---

## 2. Sauvegarde automatique (recommandée)

Le script `scripts/backup.sh` lit les identifiants depuis `config/config.php`
(aucun mot de passe n'est écrit dans le script).

```bash
bash scripts/backup.sh
```

Il produit dans `storage/backups/` :

- `db-AAAAMMJJ-HHMMSS.sql.gz` — dump complet (structure + données)
- `uploads-AAAAMMJJ-HHMMSS.tar.gz` — images
- `config-AAAAMMJJ-HHMMSS.tar.gz` — configuration

Puis supprime les archives de plus de 14 jours (`RETENTION_DAYS` modifiable).

### Planification (cron)

```cron
0 2 * * * /usr/bin/bash /var/www/zenabe-shop/scripts/backup.sh >> /var/www/zenabe-shop/storage/logs/backup.log 2>&1
```

Sur cPanel : *Tâches Cron* → fréquence quotidienne → commande ci-dessus avec chemins absolus.

### Sauvegarde manuelle

```bash
mysqldump -u zenabe -p --single-transaction --quick zenabe_shop | gzip > zenabe-$(date +%F).sql.gz
tar -czf uploads-$(date +%F).tar.gz -C storage uploads
```

---

## 3. Restauration

### 3.1 Restauration de la base

```bash
bash scripts/restore.sh storage/backups/db-20261130-020000.sql.gz
```

Le script demande une confirmation explicite (`oui`) avant d'écraser la base.

Équivalent manuel :

```bash
gunzip -c storage/backups/db-20261130-020000.sql.gz | mysql -u zenabe -p zenabe_shop
```

### 3.2 Restauration des images

```bash
tar -xzf storage/backups/uploads-20261130-020000.tar.gz -C storage/
chmod -R 775 storage/uploads
```

### 3.3 Restauration de la configuration

```bash
tar -xzf storage/backups/config-20261130-020000.tar.gz -C .
```

### 3.4 Vérifications après restauration

```bash
php tests/run.php
```

Puis dans l'administration :
- le nombre de commandes correspond à la veille ;
- les stocks sont cohérents avec `stock_movements` ;
- les images s'affichent sur la fiche produit ;
- une commande test peut être créée puis annulée.

---

## 4. Procédure de reprise après sinistre

1. **Ne rien réinstaller sur l'ancien serveur.** Récupérer d'abord la dernière sauvegarde.
2. Installer PHP + MySQL sur le nouveau serveur (voir `docs/DEPLOIEMENT.md`).
3. Recréer la base vide : `CREATE DATABASE zenabe_shop CHARACTER SET utf8mb4;`
4. Importer le dernier dump : `gunzip -c db-XXXX.sql.gz | mysql -u … zenabe_shop`
5. Restaurer `storage/uploads/` et `config/config.php`.
6. Vérifier les permissions (`775` sur `storage` et `config`).
7. Tester la boutique et l'administration.
8. Si le domaine change, mettre à jour `app.url` dans `config/config.php`.

**Objectif de reprise :** moins d'une heure avec une sauvegarde du jour.

---

## 5. Test de restauration (à faire une fois par trimestre)

Une sauvegarde non testée n'est pas une sauvegarde.

1. Créer une base de test : `CREATE DATABASE zenabe_test;`
2. Importer le dernier dump dans cette base.
3. Pointer temporairement une copie du projet sur `zenabe_test`.
4. Vérifier : accueil, catalogue, fiche produit, commandes dans l'administration.
5. Supprimer la base de test une fois la vérification faite.

Noter la date du test dans un carnet : c'est la preuve que la procédure fonctionne.

---

## 6. Bonnes pratiques complémentaires

- **Conserver 3 générations** : quotidienne (14 jours), hebdomadaire (8 semaines), mensuelle (12 mois).
- **Chiffrer** les archives contenant des données clients si elles sortent du serveur
  (`gpg -c fichier.sql.gz`).
- **Tester la restauration** avant toute mise à jour importante.
- **Ne jamais** stocker de sauvegarde dans `public/`.
- **Documenter** chaque restauration effectuée (date, cause, durée).
- Les données personnelles (nom, téléphone, adresse) sont concernées par la confidentialité :
  limiter l'accès aux archives aux seules personnes habilitées.
