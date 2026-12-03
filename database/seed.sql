-- =====================================================================
-- ZENABE SHOP — Données initiales de configuration
-- Aucune vente, aucun client et aucun produit fictif n'est inséré ici.
-- Les valeurs de livraison et de contact sont des valeurs par défaut
-- à ajuster depuis l'administration (Paramètres / Livraisons).
-- =====================================================================
SET NAMES utf8mb4;

INSERT INTO settings (setting_key, setting_value, setting_group) VALUES
('shop_name', 'ZENABE SHOP', 'identity'),
('shop_slogan', 'Votre style, votre élégance.', 'identity'),
('currency', 'FCFA', 'identity'),
('color_primary', '#511F32', 'identity'),
('color_secondary', '#F7F0E7', 'identity'),
('color_accent', '#C6A56A', 'identity'),
('logo', '', 'identity'),
('hero_image', '', 'identity'),
('hero_badge', 'Nouvelle collection', 'identity'),
('hero_title', 'L''élégance qui vous ressemble', 'identity'),
('hero_text', 'Des pièces choisies avec soin pour la femme, l''homme et l''enfant. Livraison rapide à Ouagadougou et partout au Burkina Faso.', 'identity'),
('about_text', 'ZENABE SHOP sélectionne des vêtements et accessoires pour toute la famille, avec un soin particulier apporté à la qualité des tissus et à l''élégance des coupes. Chaque commande est préparée avec attention depuis Ouagadougou.', 'identity'),
('phone', '', 'contact'),
('whatsapp', '', 'contact'),
('email', '', 'contact'),
('shop_address', 'Ouagadougou, Burkina Faso', 'contact'),
('opening_hours', 'Lundi au samedi, 9h à 19h', 'contact'),
('facebook', '', 'contact'),
('instagram', '', 'contact'),
('tiktok', '', 'contact'),
('ifu', '', 'contact'),
('delivery_notice', 'Livraison à Ouagadougou et dans tout le Burkina Faso', 'delivery'),
('delivery_info', 'Livraison à domicile ou en point de retrait à Ouagadougou sous 24 à 72 heures. Paiement à la livraison, Orange Money ou Moov Money.', 'delivery'),
('return_policy', 'Échange sous 48h si article non porté', 'delivery'),
('default_delivery_fee', '1000', 'delivery'),
('orange_money_number', '', 'payments'),
('orange_money_name', '', 'payments'),
('moov_money_number', '', 'payments'),
('moov_money_name', '', 'payments'),
('payment_instructions', 'Envoyez le montant exact au numéro marchand indiqué, puis saisissez la référence de transaction reçue par SMS. La boutique vérifie chaque paiement avant préparation du colis.', 'payments'),
('meta_description', 'Boutique en ligne de vêtements et accessoires de mode au Burkina Faso : femmes, hommes, enfants. Paiement à la livraison, Orange Money, Moov Money.', 'seo'),
('keywords', 'boutique en ligne Burkina Faso, vêtements Ouagadougou, mode africaine, ZENABE SHOP', 'seo')
ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value);

INSERT INTO categories (name, slug, description, position, is_active) VALUES
('Femmes', 'femmes', 'Robes, ensembles, blouses et tenues élégantes pour la femme.', 1, 1),
('Hommes', 'hommes', 'Chemises, costumes et tenues modernes pour l''homme.', 2, 1),
('Enfants', 'enfants', 'Vêtements confortables et soignés pour les enfants.', 3, 1),
('Accessoires', 'accessoires', 'Sacs, ceintures, bijoux et foulards pour compléter votre style.', 4, 1)
ON DUPLICATE KEY UPDATE name = VALUES(name);

INSERT INTO delivery_zones (name, city, fee, estimated_days, is_active, position) VALUES
('Ouagadougou centre', 'Ouagadougou', 1000, '24h', 1, 1),
('Ouagadougou périphérie', 'Ouagadougou', 1500, '24 à 48h', 1, 2),
('Bobo-Dioulasso', 'Bobo-Dioulasso', 3000, '48 à 72h', 1, 3),
('Autres villes du Burkina', 'National', 3500, '3 à 5 jours', 1, 4);
