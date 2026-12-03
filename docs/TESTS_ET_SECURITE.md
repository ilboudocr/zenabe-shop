# Plan de tests et dossier sécurité — ZENABE SHOP

---

## 1. Tests automatisés

### 1.1 Tests applicatifs (`tests/run.php`)

```bash
php tests/run.php
```

Résultat du dernier passage sur l'environnement de recette : **15/15 réussis**.

| # | Test | Ce qui est vérifié |
|---|---|---|
| 1 | Formatage monétaire | `25 000 FCFA`, séparateurs, zéro |
| 2 | Slug URL | accents, caractères spéciaux, cas vide |
| 3 | Prix effectif / remise | promo valide, promo incohérente ignorée, pourcentage |
| 4 | Libellé de stock | rupture, stock faible, en stock |
| 5 | Validation champs | obligatoire, e-mail, téléphone |
| 6 | Liste blanche | mode de paiement inconnu refusé |
| 7 | Mots de passe | hash bcrypt, vérification, hash nul |
| 8 | CSRF | génération, validation, jeton falsifié |
| 9 | Nom de fichier | tentative de traversée `../../etc/…` neutralisée |
| 10 | Échappement XSS | `<script>` transformé en entités |
| 11 | Base de données | 23 tables présentes |
| 12 | Recherche produit | filtres prix / catégorie / pagination |
| 13 | Code promo | remise, panier minimum, code inconnu |
| 14 | **Commande transactionnelle** | création, stock 10 → 7, refus si stock insuffisant, annulation → stock 10 |
| 15 | Panier | ajout, quantité, suppression |

### 1.2 Tests HTTP (`tests/smoke.sh`)

```bash
BASE_URL=http://127.0.0.1:8080 bash tests/smoke.sh
```

15 contrôles : chaque page publique répond 200 sans erreur PHP, l'administration redirige
vers la connexion, `config/config.php` et `storage/logs/` renvoient 403.

---

## 2. Scénarios fonctionnels testés manuellement

| Scénario | Résultat attendu | Vérifié |
|---|---|---|
| Ajout au panier sans taille obligatoire | Message « Veuillez choisir une taille disponible » | ✔ |
| Ajout au panier avec taille et couleur | Article ajouté, compteur mis à jour | ✔ |
| Quantité supérieure au stock | Refus explicite avec le stock restant | ✔ |
| Code promo valide | Remise appliquée et affichée | ✔ |
| Code promo sous le panier minimum | Refus avec le montant requis | ✔ |
| Commande paiement à la livraison | Commande créée, total = sous-total − remise + livraison | ✔ |
| Commande Orange Money | Statut paiement `pending`, instructions affichées | ✔ |
| Déclaration de référence | Paiement `awaiting_confirmation`, notification admin | ✔ |
| Confirmation du paiement par l'admin | Commande `paid`, client notifié | ✔ |
| Rejet du paiement | Paiement `rejected`, commande `unpaid`, motif visible | ✔ |
| Changement de statut commande | Historique mis à jour, notification client | ✔ |
| Annulation de commande | Stock restitué une seule fois, mouvement `in` tracé | ✔ |
| Création produit + téléversement | Image enregistrée, redimensionnée, miniature générée | ✔ |
| Tentative de téléversement `.php` | Refus (format non autorisé) | ✔ |
| Avis client avec `<script>` | Enregistré échappé, modéré avant publication | ✔ |
| 6e tentative de connexion admin | Blocage 15 minutes | ✔ |
| POST sans jeton CSRF | Erreur 419 | ✔ |
| Inscription client | Compte créé, session ouverte, panier rattaché | ✔ |
| Suivi de commande | Numéro + téléphone requis, historique affiché | ✔ |
| Export CSV | Fichier téléchargé, encodage Excel (BOM UTF-8) | ✔ |
| Facture imprimable | Mise en page sans navigation, totaux corrects | ✔ |
| Modération d'un avis | Avis publié puis supprimé depuis l'administration | ✔ |

---

## 3. Checklist sécurité (à repasser avant chaque mise en ligne)

### Configuration
- [ ] `app.env = production` et `app.debug = false`
- [ ] `app.url` en `https://` sans slash final
- [ ] `security.force_https = true` et certificat valide
- [ ] `config/config.php` inaccessible depuis le navigateur (test HTTP)
- [ ] Dossier `install/` supprimé
- [ ] Utilisateur MySQL dédié, droits limités à la base (jamais `root`)
- [ ] `storage/`, `config/` en `775` maximum, jamais `777`

### Authentification
- [ ] Mot de passe administrateur ≥ 12 caractères, unique
- [ ] Limitation des tentatives active (test : 6 échecs → blocage)
- [ ] Comptes administrateurs inutilisés désactivés
- [ ] Mots de passe stockés en bcrypt (jamais en clair)

### Données
- [ ] Toutes les requêtes utilisent PDO préparé (revue de code)
- [ ] Aucune concaténation de variable dans le SQL
- [ ] Toutes les sorties passent par `e()`
- [ ] Montants recalculés côté serveur à la commande
- [ ] Transactions sur commande, stock et paiement

### Formulaires
- [ ] `csrf_field()` présent dans chaque formulaire POST
- [ ] `csrf_check()` appelé dans chaque contrôleur POST
- [ ] Validation serveur (`Validator`) sur tous les champs
- [ ] Listes blanches pour les valeurs fermées (statuts, modes de paiement, rôles)

### Fichiers
- [ ] Type MIME réel vérifié (`finfo`)
- [ ] Taille limitée à 3 Mo par image
- [ ] Nom de fichier aléatoire, extension imposée
- [ ] Exécution PHP désactivée dans `storage/uploads/`
- [ ] `media.php` sans traversée de répertoire

### Journalisation et sauvegardes
- [ ] `admin_logs` alimenté pour chaque action sensible
- [ ] `storage/logs/` consulté après chaque déploiement
- [ ] Sauvegarde quotidienne active et **testée**
- [ ] Conservation 14 jours minimum, copie hors serveur

### Paiement
- [ ] Numéros marchand corrects dans *Paramètres › Mobile Money*
- [ ] Aucun paiement confirmé sans vérification du relevé
- [ ] Le statut `paid` n'est jamais attribué automatiquement

---

## 4. Tests de sécurité à exécuter manuellement

| Test | Commande / action | Résultat attendu |
|---|---|---|
| Accès direct à la configuration | `curl -i https://site/config/config.php` | 403 ou 404 |
| Accès au dossier de sauvegardes | `curl -i https://site/storage/backups/` | 403 |
| Injection SQL sur la recherche | `?q=' OR 1=1 --` | Aucun résultat anormal, aucune erreur SQL |
| XSS sur la recherche | `?q=<script>alert(1)</script>` | Balise affichée en texte |
| CSRF | POST sans `_token` | Erreur 419 |
| Élévation de privilèges | `curl -i https://site/admin/index.php` sans session | Redirection 302 vers la connexion |
| Traversée de répertoire | `/media.php?f=../../config/config.php` | Image de remplacement, aucun fichier servi |
| Téléversement PHP | Envoyer `test.php` comme image | Refus « Format non autorisé » |
| Brute-force | 6 mauvais mots de passe | Blocage 15 minutes |
| Énumération de commandes | `/confirmation.php?numero=ZS-…` sans session ni téléphone | 404 |

---

## 5. Journal des tests

| Date | Version | Tests applicatifs | Tests HTTP | Testé par |
|---|---|---|---|---|
| 30/11/2026 | 1.0 | 15/15 | 15/15 | IBELEC |

À compléter à chaque évolution du code.
