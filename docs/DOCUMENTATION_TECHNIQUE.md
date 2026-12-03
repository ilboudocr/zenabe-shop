# Documentation technique — ZENABE SHOP

Version 1.0 — réalisée par IBELEC (Ouagadougou).

---

## 1. Architecture générale

```
Navigateur
   │
   ├─ public/*.php ......... pages publiques (contrôleur + vue)
   ├─ admin/*.php .......... pages d'administration (contrôleur + vue)
   │
   └─ includes/bootstrap.php  ← point d'entrée commun
        ├─ config/config.php        configuration (BDD, app, sécurité)
        ├─ session sécurisée        cookie HttpOnly, SameSite, expiration
        ├─ autoload PSR-4           App\ → app/
        ├─ includes/functions.php   helpers globaux
        └─ includes/view.php        moteur de vues PHP
              │
              ├─ app/services/*   logique métier (Auth, Cart, OrderService, …)
              └─ app/models/*     accès aux données (Product, Category, Order, Coupon)
                    │
                    └─ App\Services\Database  → PDO → MySQL
```

**Choix assumés :**
- Pas de framework : aucune dépendance à maintenir, hébergement mutualisé compatible.
- Pages PHP procédurales pour les points d'entrée (lisibles, faciles à reprendre),
  logique métier isolée dans `app/services` (testable, réutilisable).
- Toutes les écritures passent par des services, jamais directement depuis une vue.

---

## 2. Base de données (23 tables)

| Table | Rôle | Points clés |
|---|---|---|
| `admins` | Comptes d'administration | `role` (super_admin / manager), `password_hash` bcrypt |
| `customers` | Clients | téléphone unique, `password_hash` nullable (commande invité) |
| `categories` | Catégories | `slug` unique, auto-référence `parent_id` |
| `products` | Produits | `reference` et `slug` uniques, `sale_price`, `stock_quantity`, `archived_at` |
| `product_images` | Photos | `is_primary`, `position`, suppression en cascade |
| `product_sizes` | Tailles | stock par taille, unique (produit, taille) |
| `product_colors` | Couleurs | nom + code hexadécimal |
| `product_variants` | Variantes | combinaison taille × couleur (extension future) |
| `carts` | Paniers | `session_token` unique, `customer_id` nullable |
| `cart_items` | Lignes de panier | unique (panier, produit, taille, couleur) |
| `orders` | Commandes | `order_number` unique, statuts et statut de paiement, totaux figés |
| `order_items` | Lignes de commande | copie du nom, de la référence et du prix au moment de l'achat |
| `order_status_history` | Historique | une ligne par changement de statut |
| `payments` | Paiements | référence de transaction, `confirmed_by`, `confirmed_at` |
| `deliveries` | Livraisons | unique par commande, livreur, statut, date estimée |
| `delivery_zones` | Zones | frais et délai estimé |
| `stock_movements` | Mouvements | `in` / `out` / `adjustment`, `stock_after`, référence commande |
| `coupons` | Codes promo | pourcentage ou montant fixe, dates, quota d'utilisation |
| `reviews` | Avis | modération par `is_approved` |
| `notifications` | File de notifications | statut réel : `sent`, `failed`, `skipped` |
| `settings` | Paramètres | clé/valeur, modifiables depuis l'administration |
| `admin_logs` | Audit | action, entité, IP, user-agent |
| `login_attempts` | Anti brute-force | compteur par (identifiant, IP) |

**Intégrité :**
- Moteur InnoDB, `utf8mb4_unicode_ci`.
- Clés étrangères avec `ON DELETE CASCADE` (données filles) ou `SET NULL` (références facultatives).
- `order_items.product_id` est en `SET NULL` : l'historique des commandes survit à l'archivage
  ou à la suppression d'un produit.
- Index sur les colonnes filtrées : `status`, `payment_status`, `created_at`, `slug`, `reference`.

---

## 3. Flux métier

### 3.1 Ajout au panier

`Cart::add($productId, $size, $color, $qty)`

1. Le produit doit être actif et non archivé.
2. La taille et la couleur doivent exister pour ce produit.
3. Le stock disponible est vérifié (global et par taille).
4. Le prix unitaire est enregistré (prix promo appliqué si valide).
5. Le panier est identifié par un jeton de session stocké en base
   (`carts.session_token`), ce qui permet la persistance et le rattachement
   automatique au compte client à la connexion (`Cart::attachCustomer`).

### 3.2 Création de commande (transactionnel)

`OrderService::create(...)` — une seule transaction SQL :

1. `SELECT … FOR UPDATE` sur chaque produit (verrou pessimiste, anti-survente).
2. Vérification du stock global et par taille.
3. Recalcul **côté serveur** du prix, du sous-total, de la remise et des frais de livraison
   (les montants envoyés par le client ne sont jamais utilisés).
4. Insertion de la commande avec numéro unique `ZS-AAAAMMJJ-XXXXX`.
5. Insertion des lignes (`order_items`) avec copie du nom, de la référence et du prix.
6. Décrémentation du stock + écriture d'un mouvement `out` (réservation).
7. Création du paiement (`pending`) avec le numéro marchand configuré.
8. Création de la livraison (`pending`) avec la date estimée de la zone.
9. Historique de statut initial.
10. Consommation du code promo (`used_count + 1`).
11. **Commit**, puis notifications (hors transaction : un échec d'envoi n'annule pas la commande).

Toute exception provoque un `rollBack` complet : aucune commande partielle, aucun stock perdu.

### 3.3 Changement de statut

`OrderService::updateStatus($id, $status, $adminId, $note)`

- Statuts : `pending → confirmed → preparing → shipped → out_for_delivery → delivered`, plus `cancelled`.
- Une **annulation** restitue le stock (produit + taille) et écrit un mouvement `in`.
  La restitution n'a lieu qu'une fois : une commande déjà annulée ne restitue rien de plus.
- Les statuts `shipped`, `out_for_delivery`, `delivered` synchronisent le module livraison.
- Chaque changement alimente `order_status_history` et déclenche une notification client.

### 3.4 Paiement Mobile Money

```
Client choisit Orange/Moov Money
        ↓
Commande créée : orders.payment_status = 'pending', payments.status = 'pending'
        ↓
Page de confirmation : numéro marchand + instructions
        ↓
Client déclare sa référence : payments.status = 'awaiting_confirmation'
                              orders.payment_status = 'pending'
                              notification WhatsApp à l'administratrice
        ↓
Administratrice vérifie sur son relevé, puis :
   ├─ Confirmer → payments.status = 'confirmed', orders.payment_status = 'paid'
   └─ Rejeter   → payments.status = 'rejected', motif, orders.payment_status = 'unpaid'
```

**Aucun paiement n'est marqué payé automatiquement.** `PaymentService::confirmFromProvider()`
est le point d'entrée prévu pour une future API officielle : il devra vérifier la signature
du prestataire avant tout changement de statut.

### 3.5 Stock

| Événement | Type de mouvement | Effet |
|---|---|---|
| Commande validée | `out` (négatif) | stock − quantité |
| Annulation | `in` (positif) | stock + quantité |
| Réapprovisionnement | `in` | stock + quantité |
| Perte / casse / don | `out` | stock − quantité |
| Inventaire | `adjustment` | stock = quantité constatée |

Chaque mouvement enregistre `stock_after` : le stock est reconstituable à partir de l'historique.

### 3.6 Notifications

`NotificationService::queue()` écrit une ligne, puis `dispatch()` tente l'envoi :

| Canal | Condition d'envoi | Si non configuré |
|---|---|---|
| `internal` | toujours | envoyé immédiatement (visible dans le journal admin) |
| `email` | `mail.enabled` + hôte SMTP | `skipped` + motif |
| `whatsapp` | `whatsapp.enabled` + API + token | `skipped` + motif |

Le statut `skipped` et le message d'erreur sont affichés dans *Administration › Journal*,
ce qui évite toute illusion d'un envoi qui n'a pas eu lieu.

---

## 4. Sécurité — implémentation

| Risque | Mesure | Fichier |
|---|---|---|
| Injection SQL | 100 % requêtes préparées PDO, `ATTR_EMULATE_PREPARES = false`, identifiants de colonnes validés par regex | `app/services/Database.php` |
| XSS | `e()` (htmlspecialchars ENT_QUOTES) sur toutes les sorties + CSP | `includes/functions.php`, `bootstrap.php` |
| CSRF | jeton 32 octets par session, `hash_equals`, vérifié sur chaque POST | `Security.php`, `csrf_check()` |
| Mots de passe | `password_hash` / `password_verify` (bcrypt), coût par défaut | `Security.php` |
| Brute-force | 5 tentatives / 15 minutes par (identifiant, IP), table `login_attempts` | `Security.php` |
| Détournement de session | `session_regenerate_id(true)` à la connexion, expiration d'inactivité | `Auth.php`, `bootstrap.php` |
| Vol de cookie | `HttpOnly`, `SameSite=Lax`, `Secure` sous HTTPS | `bootstrap.php` |
| Téléversement malveillant | MIME réel (`finfo`), `getimagesize`, extension imposée, nom aléatoire, exécution PHP désactivée | `UploadService.php`, `storage/uploads/.htaccess` |
| Accès aux fichiers privés | `.htaccess` + règles racine + `media.php` sans traversée de répertoire | `.htaccess`, `public/media.php` |
| Élévation de privilèges | `require_admin()`, `require_super_admin()` | `Auth.php`, `admin/_bootstrap.php` |
| Absence de traçabilité | `admin_logs` + journaux fichiers | `Logger.php` |
| Fuite d'information | `display_errors = 0` en production, pages d'erreur personnalisées | `bootstrap.php`, `app/views/errors` |

Bonnes pratiques à respecter lors des évolutions :
1. Ne jamais concaténer une variable dans une requête SQL.
2. Ne jamais afficher une donnée sans `e()`.
3. Tout formulaire POST doit contenir `csrf_field()` et le contrôleur doit appeler `csrf_check()`.
4. Toute écriture métier passe par un service, dans une transaction si plusieurs tables sont touchées.
5. Ne jamais modifier un montant reçu du client : recalculer depuis la base.

---

## 5. Référencement et performance

- URL lisibles (`produit.php?slug=…`, réécriture `/produit/slug` prête dans `.htaccess`)
- Balises `title`, `description`, `canonical`, Open Graph sur toutes les pages
- `sitemap.php` dynamique (produits + catégories), `robots.txt` avec exclusion des pages privées
- Images : `loading="lazy"`, dimensions déclarées, redimensionnement à 1400 px à l'envoi
- Pagination du catalogue (12 par page par défaut, `config.app.items_per_page`)
- Cache navigateur : 30 jours sur les médias, 7 jours sur CSS/JS, versionnement par `filemtime`
- Compression gzip via `mod_deflate`
- Requêtes indexées, une seule requête par liste (sous-requêtes pour l'image principale)

---

## 6. Points d'extension prévus

| Extension | Où intervenir |
|---|---|
| API de paiement officielle (Orange/Moov/prestataire) | `PaymentService::confirmFromProvider()` + webhook à créer |
| Envoi d'e-mails réel (SMTP) | `NotificationService::sendEmail()` (remplacer `mail()` par PHPMailer) |
| WhatsApp Business (Meta Cloud API / Twilio) | `NotificationService::sendWhatsApp()` + section `whatsapp` de la config |
| Variantes taille × couleur | table `product_variants` déjà présente |
| Multi-langue | externaliser les libellés de `includes/functions.php` et des vues |
| Calcul de marge | ajouter `purchase_price` à `products` puis étendre `Stats` |
| Facturation PDF | `admin/facture.php` (impression navigateur) ou bibliothèque PDF |

---

## 7. Conventions de code

- PHP 8, `declare(strict_types=1)` dans les services et modèles.
- Nommage : `PascalCase` pour les classes, `camelCase` pour les méthodes, `snake_case` pour les colonnes SQL.
- Services : méthodes statiques, une responsabilité par classe.
- Vues : aucune requête SQL, uniquement de l'affichage ; données préparées par le contrôleur.
- Messages utilisateur en français, messages techniques en anglais dans les logs.
- Chaque action administrative sensible écrit une ligne dans `admin_logs`.
