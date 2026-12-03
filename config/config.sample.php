<?php
/**
 * ZENABE SHOP - Fichier de configuration (modèle)
 * ---------------------------------------------------------------
 * 1. Copier ce fichier en config/config.php
 * 2. Renseigner les identifiants de la base de données
 * 3. Ne JAMAIS versionner config/config.php ni le rendre public
 *
 * Le programme d'installation (dossier /install) génère ce fichier
 * automatiquement lors du premier déploiement.
 */
return [
    'app' => [
        'name'        => 'ZENABE SHOP',
        'url'         => 'http://localhost:8080', // sans slash final, ex: https://shop.ibelec.tech
        'env'         => 'production',            // development | production
        'debug'       => false,                   // true uniquement en local
        'timezone'    => 'Africa/Ouagadougou',
        'locale'      => 'fr_FR',
        'currency'    => 'FCFA',
        'items_per_page' => 12,
    ],

    'db' => [
        'host'     => 'localhost',
        'port'     => 3306,
        'name'     => 'zenabe_shop',
        'user'     => 'zenabe_user',
        'password' => 'CHANGER_MOI',
        'charset'  => 'utf8mb4',
    ],

    'security' => [
        'session_name'      => 'zenabe_session',
        'session_lifetime'  => 7200,   // 2 heures d'inactivité
        'max_login_attempts'=> 5,
        'lockout_minutes'   => 15,
        'upload_max_bytes'  => 3145728, // 3 Mo
        'upload_mime'       => ['image/jpeg', 'image/png', 'image/webp'],
        'force_https'       => true,    // ignoré si app.env = development
    ],

    'mail' => [
        // Renseigner pour activer l'envoi réel des e-mails de notification.
        // Laisser vide = les notifications restent en file d'attente (jamais de faux succès).
        'enabled'     => false,
        'transport'   => 'smtp', // smtp | mail
        'host'        => '',
        'port'        => 587,
        'username'    => '',
        'password'    => '',
        'encryption'  => 'tls',
        'from_email'  => 'no-reply@zenabe.shop',
        'from_name'   => 'ZENABE SHOP',
    ],

    'whatsapp' => [
        // Fournisseur d'API WhatsApp Business (Meta Cloud API, Twilio, autre passerelle locale)
        'enabled'      => false,
        'provider'     => '',   // meta | twilio | custom
        'api_url'      => '',
        'token'        => '',
        'phone_id'     => '',
    ],
];
