<?php
/** Paramètres généraux de la boutique. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\Logger;
use App\Services\Security;
use App\Services\Settings;
use App\Services\UploadService;
use App\Services\Validator;

$admin = current_admin();
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $action = (string) post('action');

    if ($action === 'identity' || $action === 'contact' || $action === 'delivery' || $action === 'payments' || $action === 'seo') {
        $fields = match ($action) {
            'identity' => ['shop_name', 'shop_slogan', 'color_primary', 'color_secondary', 'color_accent',
                'about_text', 'hero_title', 'hero_text', 'hero_badge'],
            'contact' => ['phone', 'whatsapp', 'email', 'shop_address', 'opening_hours',
                'facebook', 'instagram', 'tiktok', 'ifu'],
            'delivery' => ['delivery_notice', 'delivery_info', 'return_policy', 'default_delivery_fee'],
            'payments' => ['orange_money_number', 'moov_money_number', 'orange_money_name', 'moov_money_name', 'payment_instructions'],
            'seo' => ['meta_description', 'keywords'],
        };

        $values = [];
        foreach ($fields as $field) {
            $values[$field] = (string) post($field);
        }
        if ($action === 'identity' && $values['shop_name'] === '') {
            $errors['shop_name'] = 'Le nom de la boutique est obligatoire.';
        }
        foreach (['color_primary', 'color_secondary', 'color_accent'] as $colorKey) {
            if (isset($values[$colorKey]) && $values[$colorKey] !== ''
                && !preg_match('/^#[0-9A-Fa-f]{6}$/', $values[$colorKey])) {
                $errors[$colorKey] = 'Couleur invalide (format #RRGGBB).';
            }
        }

        // Téléversements (logo, bannière)
        foreach (['logo', 'hero_image'] as $imageKey) {
            if (!empty($_FILES[$imageKey]['name'])) {
                try {
                    $values[$imageKey] = UploadService::image($_FILES[$imageKey], 'brand');
                } catch (Throwable $e) {
                    $errors[$imageKey] = $e->getMessage();
                }
            }
        }

        if (!$errors) {
            Settings::setMany($values, $action);
            Logger::admin('settings.update', 'settings', null, 'Section : ' . $action);
            flash('success', 'Paramètres enregistrés.');
            redirect('admin/parametres.php#' . $action);
        }
    }

    if ($action === 'admin_create') {
        require_super_admin();
        $data = ['full_name' => post('full_name'), 'email' => post('email'), 'password' => (string) ($_POST['password'] ?? '')];
        $errors = Validator::validate($data, ['full_name' => 'required|max:120', 'email' => 'required|email|max:180',
            'password' => 'required|password'], ['full_name' => 'Nom', 'email' => 'E-mail', 'password' => 'Mot de passe']);
        if (!$errors && Database::value('SELECT id FROM admins WHERE email = ?', [strtolower($data['email'])])) {
            $errors['email'] = 'Un administrateur utilise déjà cette adresse.';
        }
        if (!$errors) {
            $id = Database::insert('admins', [
                'full_name' => $data['full_name'],
                'email' => strtolower($data['email']),
                'password_hash' => Security::hashPassword($data['password']),
                'role' => post('role') === 'super_admin' ? 'super_admin' : 'manager',
                'is_active' => 1,
            ]);
            Logger::admin('admin.create', 'admin', $id, $data['email']);
            flash('success', 'Administrateur créé.');
            redirect('admin/parametres.php#equipe');
        }
    }

    if ($action === 'password') {
        $current = (string) ($_POST['current_password'] ?? '');
        $new = (string) ($_POST['new_password'] ?? '');
        $row = Database::fetch('SELECT * FROM admins WHERE id = ?', [(int) $admin['id']]);
        if (!Security::verifyPassword($current, $row['password_hash'] ?? null)) {
            $errors['current_password'] = 'Mot de passe actuel incorrect.';
        } elseif (mb_strlen($new) < 8) {
            $errors['new_password'] = 'Le nouveau mot de passe doit contenir au moins 8 caractères.';
        } elseif ($new !== ($_POST['new_password_confirm'] ?? '')) {
            $errors['new_password'] = 'Les deux mots de passe ne correspondent pas.';
        } else {
            Database::update('admins', ['password_hash' => Security::hashPassword($new)], 'id = ?', [(int) $admin['id']]);
            Logger::admin('admin.password', 'admin', (int) $admin['id']);
            flash('success', 'Mot de passe mis à jour.');
            redirect('admin/parametres.php#equipe');
        }
    }
}

admin_page('admin/settings', [
    'settings' => Settings::all(),
    'admins' => Database::fetchAll('SELECT id, full_name, email, role, is_active, last_login_at FROM admins ORDER BY id ASC'),
    'errors' => $errors ?: errors(),
], ['title' => 'Paramètres', 'active' => 'parametres']);
