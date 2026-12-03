-- =====================================================================
-- ZENABE SHOP — Jeu de données de DÉMONSTRATION (facultatif)
-- À importer uniquement en local ou pour la formation.
-- Ces produits sont explicitement identifiés comme fictifs :
-- ils ne représentent aucune vente réelle. Supprimez-les avant
-- la mise en ligne commerciale.
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Robe longue satinée (démo)', 'robe-longue-satinee-demo', 'ZS-DEMO01',
       'Produit de démonstration — robe fluide à ceinture nouée.',
       'Article fictif destiné aux tests de la plateforme. Remplissez la fiche depuis l''administration avec vos propres photos et descriptions.',
       25000, 19500, 12, 3, 1, 1, 1
FROM categories c WHERE c.slug = 'femmes'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Ensemble deux pièces (démo)', 'ensemble-deux-pieces-demo', 'ZS-DEMO02',
       'Produit de démonstration — haut et pantalon assortis.',
       'Article fictif destiné aux tests de la plateforme.',
       32000, NULL, 8, 3, 1, 1, 1
FROM categories c WHERE c.slug = 'femmes'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Chemise en coton (démo)', 'chemise-coton-demo', 'ZS-DEMO03',
       'Produit de démonstration — coupe droite, col italien.',
       'Article fictif destiné aux tests de la plateforme.',
       18000, 15000, 15, 4, 1, 1, 1
FROM categories c WHERE c.slug = 'hommes'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Costume deux pièces (démo)', 'costume-deux-pieces-demo', 'ZS-DEMO04',
       'Produit de démonstration — veste et pantalon.',
       'Article fictif destiné aux tests de la plateforme.',
       65000, NULL, 5, 2, 1, 0, 1
FROM categories c WHERE c.slug = 'hommes'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Robe enfant fleurie (démo)', 'robe-enfant-fleurie-demo', 'ZS-DEMO05',
       'Produit de démonstration — coton léger.',
       'Article fictif destiné aux tests de la plateforme.',
       12000, 9500, 10, 3, 1, 0, 1
FROM categories c WHERE c.slug = 'enfants'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Sac à main cuir (démo)', 'sac-a-main-cuir-demo', 'ZS-DEMO06',
       'Produit de démonstration — bandoulière ajustable.',
       'Article fictif destiné aux tests de la plateforme.',
       22000, NULL, 7, 3, 1, 1, 1
FROM categories c WHERE c.slug = 'accessoires'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Foulard imprimé (démo)', 'foulard-imprime-demo', 'ZS-DEMO07',
       'Produit de démonstration — motif wax.',
       'Article fictif destiné aux tests de la plateforme.',
       8000, 6500, 20, 5, 1, 0, 1
FROM categories c WHERE c.slug = 'accessoires'
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO products (category_id, name, slug, reference, short_description, description, price, sale_price, stock_quantity, low_stock_threshold, is_active, is_featured, is_new)
SELECT c.id, 'Polo enfant (démo)', 'polo-enfant-demo', 'ZS-DEMO08',
       'Produit de démonstration — maille respirante.',
       'Article fictif destiné aux tests de la plateforme.',
       9000, NULL, 0, 3, 1, 0, 1
FROM categories c WHERE c.slug = 'enfants'
ON DUPLICATE KEY UPDATE name = VALUES(name);

-- Tailles
INSERT IGNORE INTO product_sizes (product_id, size, stock_quantity)
SELECT p.id, s.size, s.qty FROM products p
JOIN (SELECT 'S' AS size, 4 AS qty UNION ALL SELECT 'M', 4 UNION ALL SELECT 'L', 4) s
WHERE p.reference LIKE 'ZS-DEMO%';

INSERT IGNORE INTO product_sizes (product_id, size, stock_quantity)
SELECT p.id, 'Unique', 5 FROM products p WHERE p.reference IN ('ZS-DEMO06','ZS-DEMO07');

-- Couleurs
INSERT IGNORE INTO product_colors (product_id, color_name, color_hex)
SELECT p.id, 'Bordeaux', '#511F32' FROM products p WHERE p.reference LIKE 'ZS-DEMO%';
INSERT IGNORE INTO product_colors (product_id, color_name, color_hex)
SELECT p.id, 'Beige', '#E8D9C3' FROM products p WHERE p.reference LIKE 'ZS-DEMO%';
INSERT IGNORE INTO product_colors (product_id, color_name, color_hex)
SELECT p.id, 'Noir', '#292326' FROM products p WHERE p.reference IN ('ZS-DEMO03','ZS-DEMO04','ZS-DEMO06');
