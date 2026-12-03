# Guide d'utilisation de l'administration — ZENABE SHOP

Ce guide est destiné à la propriétaire de la boutique. Il décrit les gestes du quotidien,
depuis un téléphone ou un ordinateur.

---

## 1. Se connecter

1. Ouvrir `https://votre-site/admin/login.php`
2. Saisir l'e-mail et le mot de passe choisis à l'installation
3. Après 5 tentatives incorrectes, l'accès est bloqué 15 minutes (protection contre les intrus)

Sur téléphone, ajoutez la page d'accueil du site à votre écran d'accueil pour un accès rapide.

---

## 2. Tableau de bord

Affiché dès la connexion :

- **Chiffre d'affaires** : total des commandes non annulées
- **Montants encaissés** : commandes dont le paiement est confirmé
- **En attente de paiement** : montant restant à encaisser
- **Commandes** : total, en attente, livrées
- **Clients**, **produits en rupture**, **stocks faibles**
- **Graphique des ventes** sur 14 jours
- **Dernières commandes** et **alertes de stock**

> Le chiffre d'affaires n'est pas un bénéfice : il ne tient pas compte de vos coûts d'achat.

---

## 3. Ajouter un produit

*Produits → « + Ajouter un produit »*

1. **Nom** du produit (obligatoire)
2. **Référence** : laisser vide pour générer automatiquement (`ZS-XXXXXX`)
3. **Catégorie** : Femmes, Hommes, Enfants, Accessoires
4. **Accroche courte** : une phrase visible dans la liste
5. **Description complète** : matières, coupe, conseils d'entretien
6. **Tailles** : ajouter une ligne par taille (S, M, L, XL, 38, 40…) avec le stock par taille
7. **Couleurs** : nom + code couleur (sélecteur de couleur)
8. **Prix normal** en FCFA, **prix promotionnel** si le produit est en promo
9. **Stock total** et **seuil d'alerte** (ex. 3 : alerte quand il reste 3 pièces)
10. **Photos** : JPG/PNG/WEBP, 3 Mo maximum, jusqu'à 8 par envoi
11. **Visibilité** : produit visible, mis en avant sur l'accueil, badge « Nouveau »
12. Enregistrer

**Conseil photo** : lumière naturelle, fond neutre, format portrait. La première photo
(définie avec « Définir ») est celle affichée dans le catalogue.

Pour retirer un produit de la vente sans perdre l'historique : **Archiver**
(la suppression définitive n'est possible que si le produit n'a jamais été commandé).

### Modérer les avis clients

En bas de la page *Produits*, le tableau **Avis clients** liste les avis déposés.
Un avis n'apparaît sur la boutique qu'après **Publier** ; vous pouvez aussi le supprimer.
Ne publiez que des avis authentiques.

---

## 4. Traiter une commande

*Commandes* → cliquer sur le numéro

1. Vérifier les articles, l'adresse et le téléphone
2. Appeler ou écrire au client sur WhatsApp (boutons dédiés)
3. **Changer le statut** :

| Statut | Quand l'utiliser |
|---|---|
| En attente | Commande reçue, pas encore confirmée |
| Confirmée | Accord téléphonique obtenu |
| En préparation | Colis en cours de préparation |
| Expédiée | Colis remis au livreur |
| En cours de livraison | Livreur en route |
| Livrée | Client livré |
| Annulée | Commande abandonnée (le stock est automatiquement restitué) |

4. **Facture** : bouton « Facture / imprimer » (impression papier ou PDF depuis le navigateur)
5. **Export** : *Commandes → Exporter (CSV)* pour un tableur

---

## 5. Vérifier un paiement Mobile Money

*Paiements* → onglet « À vérifier »

1. Le client a envoyé l'argent et saisi sa référence de transaction
2. Ouvrir votre application Orange Money / Moov Money et **vérifier réellement** le transfert
3. Si le transfert est bien présent : **Confirmer** (le client est notifié, la commande passe en « payée »)
4. Sinon : **Rejeter** avec un motif (le client est invité à vous contacter)

> Ne confirmez jamais un paiement sans l'avoir vu sur votre relevé : le système ne vérifie pas
> l'argent à votre place, il enregistre votre décision.

---

## 6. Livraisons

*Livraisons*

- **Assigner un livreur** : nom + téléphone, puis « Assigner »
- **Statut de livraison** : à préparer, livreur assigné, colis récupéré, en cours, livré, échec
- **Zones et frais** : chaque zone a un tarif et un délai estimé
  (ex. Ouagadougou centre 1 000 FCFA / 24h)

Les frais sont ajoutés automatiquement au total quand le client choisit sa zone.

---

## 7. Stocks

*Stocks*

- **Entrée** : réapprovisionnement fournisseur
- **Sortie** : perte, casse, don, article retiré
- **Ajustement** : après un comptage, saisir le stock réel constaté

Chaque mouvement est horodaté et conserve le stock résultant. L'historique permet de
retrouver l'origine d'un écart.

Les alertes apparaissent dès qu'un produit passe sous son seuil, et en rouge en cas de rupture.

---

## 8. Promotions

*Promotions*

- **Code promo** : `ZENABE10`, remise en % ou en montant fixe, panier minimum,
  dates de début et de fin, nombre d'utilisations maximum
- **Prix promotionnels** : se définissent produit par produit (fiche produit, champ
  « Prix promotionnel »). La liste des produits en promo est visible en bas de la page.

Un code inactif ou expiré est refusé automatiquement avec un message clair pour le client.

---

## 9. Clients

*Clients*

- Liste avec nombre de commandes et total dépensé
- Fiche client : coordonnées et historique complet
- Les commandes sans compte (invité) apparaissent également, rattachées au téléphone

---

## 10. Statistiques

*Statistiques*

- Choisir une période (du / au) et une année
- Chiffre d'affaires, encaissements, reste à encaisser, frais de livraison, remises
- Graphique des ventes journalières et évolution mensuelle
- Répartition par mode de paiement et par statut
- Produits les plus vendus
- Export CSV de la période

---

## 11. Paramètres

| Section | Contenu |
|---|---|
| Identité | Nom, slogan, logo, bannière, couleurs, présentation |
| Coordonnées | Téléphone, WhatsApp, e-mail, adresse, horaires, réseaux sociaux, IFU |
| Mobile Money | Numéros marchand Orange et Moov, instructions de paiement |
| Livraison | Frais par défaut, bandeau, informations, politique d'échange |
| SEO | Description du site, mots-clés |
| Équipe | Liste des administrateurs, changement de mot de passe, ajout d'un gestionnaire |

Après modification des couleurs, rechargez la boutique : le thème s'applique partout.

---

## 12. Journal

*Journal*

- **Notifications** : chaque message (e-mail, WhatsApp, interne) avec son statut réel
  - `sent` : envoyé
  - `skipped` : aucun service configuré (le motif exact est affiché)
  - `failed` : tentative échouée
- **Actions** : qui a fait quoi, quand, depuis quelle adresse IP

C'est votre outil de contrôle en cas de doute sur une opération.

---

## 13. Gestes de sécurité au quotidien

- Ne jamais partager votre mot de passe administrateur
- Se déconnecter sur un ordinateur partagé
- Vérifier chaque paiement avant confirmation
- Consulter les alertes de stock chaque matin
- Ne pas modifier les fichiers du serveur sans sauvegarde préalable
- Signaler toute commande suspecte (numéro invalide, adresse incohérente)

---

## 14. En cas de problème

| Situation | Que faire |
|---|---|
| Impossible de se connecter | Attendre 15 minutes (blocage après 5 essais) puis réessayer |
| Page blanche | Contacter IBELEC : une erreur technique est enregistrée dans `storage/logs` |
| Commande créée deux fois | Vérifier dans *Commandes* ; annuler la commande en double (le stock est restitué) |
| Stock incorrect | Faire un **ajustement** après comptage physique |
| Client affirme avoir payé | Vérifier le relevé marchand avant toute confirmation |
| Site lent | Vérifier la taille des photos (3 Mo max, idéalement < 500 Ko) |

**Support technique :** IBELEC — Ouagadougou, Burkina Faso — https://www.ibelec.tech
