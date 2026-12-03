<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Customer;
use RuntimeException;

/**
 * Authentification administrateurs et clients.
 */
final class Auth
{
    // -----------------------------------------------------------------
    // Administrateurs
    // -----------------------------------------------------------------
    public static function attemptAdmin(string $email, string $password): array
    {
        $email = strtolower(trim($email));
        $ip = client_ip();

        if (Security::isLocked($email, $ip)) {
            return ['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans '
                . (int) config('security.lockout_minutes', 15) . ' minutes.'];
        }

        $admin = Database::fetch('SELECT * FROM admins WHERE email = ? AND is_active = 1', [$email]);
        if (!$admin || !Security::verifyPassword($password, $admin['password_hash'])) {
            Security::recordAttempt($email, $ip);
            Logger::file('auth', 'Échec de connexion admin pour ' . $email . ' depuis ' . $ip);
            return ['ok' => false, 'message' => 'Identifiants incorrects.'];
        }

        Security::clearAttempts($email, $ip);
        session_regenerate_id(true);
        $_SESSION['admin_id'] = (int) $admin['id'];
        $_SESSION['admin_name'] = $admin['full_name'];
        $_SESSION['admin_role'] = $admin['role'];
        $_SESSION['admin_last_activity'] = time();

        Database::query('UPDATE admins SET last_login_at = NOW() WHERE id = ?', [(int) $admin['id']]);
        Logger::admin('auth.login', 'admin', (int) $admin['id'], 'Connexion réussie');

        return ['ok' => true, 'message' => 'Bienvenue ' . $admin['full_name']];
    }

    public static function admin(): ?array
    {
        if (empty($_SESSION['admin_id'])) {
            return null;
        }
        return Database::fetch('SELECT id, full_name, email, role, is_active FROM admins WHERE id = ? AND is_active = 1',
            [(int) $_SESSION['admin_id']]);
    }

    public static function requireAdmin(): array
    {
        $admin = self::admin();
        if (!$admin) {
            flash('error', 'Veuillez vous connecter pour accéder à l\'administration.');
            header('Location: ' . url('admin/login.php'));
            exit;
        }
        return $admin;
    }

    public static function logoutAdmin(): void
    {
        Logger::admin('auth.logout', 'admin', (int) ($_SESSION['admin_id'] ?? 0), 'Déconnexion');
        unset($_SESSION['admin_id'], $_SESSION['admin_name'], $_SESSION['admin_role'], $_SESSION['admin_last_activity']);
        session_regenerate_id(true);
    }

    // -----------------------------------------------------------------
    // Clients
    // -----------------------------------------------------------------
    public static function register(array $data): array
    {
        $phone = preg_replace('/\s+/', '', (string) $data['phone']);
        if (Database::value('SELECT id FROM customers WHERE phone = ?', [$phone])) {
            return ['ok' => false, 'message' => 'Ce numéro de téléphone est déjà utilisé.'];
        }
        if (!empty($data['email']) && Database::value('SELECT id FROM customers WHERE email = ?', [$data['email']])) {
            return ['ok' => false, 'message' => 'Cette adresse e-mail est déjà utilisée.'];
        }

        $id = Database::insert('customers', [
            'first_name'    => $data['first_name'],
            'last_name'     => $data['last_name'],
            'email'         => $data['email'] ?: null,
            'phone'         => $phone,
            'password_hash' => Security::hashPassword($data['password']),
            'city'          => $data['city'] ?: null,
            'quartier'      => $data['quartier'] ?: null,
            'address'       => $data['address'] ?: null,
        ]);

        self::loginCustomerById($id);
        return ['ok' => true, 'message' => 'Votre compte a été créé.'];
    }

    public static function attemptCustomer(string $identifier, string $password): array
    {
        $identifier = trim($identifier);
        $ip = client_ip();

        if (Security::isLocked($identifier, $ip)) {
            return ['ok' => false, 'message' => 'Trop de tentatives. Réessayez dans quelques minutes.'];
        }

        $customer = Database::fetch(
            'SELECT * FROM customers WHERE (phone = ? OR email = ?) AND is_active = 1',
            [$identifier, strtolower($identifier)]
        );

        if (!$customer || !Security::verifyPassword($password, $customer['password_hash'])) {
            Security::recordAttempt($identifier, $ip);
            return ['ok' => false, 'message' => 'Numéro/e-mail ou mot de passe incorrect.'];
        }

        Security::clearAttempts($identifier, $ip);
        self::loginCustomerById((int) $customer['id']);
        return ['ok' => true, 'message' => 'Content de vous revoir, ' . $customer['first_name'] . ' !'];
    }

    public static function loginCustomerById(int $id): void
    {
        session_regenerate_id(true);
        $_SESSION['customer_id'] = $id;
        Cart::attachCustomer($id);
    }

    public static function customer(): ?array
    {
        if (empty($_SESSION['customer_id'])) {
            return null;
        }
        return Database::fetch('SELECT * FROM customers WHERE id = ? AND is_active = 1', [(int) $_SESSION['customer_id']]);
    }

    public static function requireCustomer(): array
    {
        $customer = self::customer();
        if (!$customer) {
            flash('error', 'Veuillez vous connecter à votre compte.');
            header('Location: ' . url('compte.php?action=connexion'));
            exit;
        }
        return $customer;
    }

    public static function logoutCustomer(): void
    {
        unset($_SESSION['customer_id']);
        session_regenerate_id(true);
    }

    public static function updatePassword(int $customerId, string $current, string $new): array
    {
        $customer = Database::fetch('SELECT * FROM customers WHERE id = ?', [$customerId]);
        if (!$customer || !Security::verifyPassword($current, $customer['password_hash'])) {
            return ['ok' => false, 'message' => 'Mot de passe actuel incorrect.'];
        }
        if (mb_strlen($new) < 8) {
            return ['ok' => false, 'message' => 'Le nouveau mot de passe doit contenir au moins 8 caractères.'];
        }
        Database::update('customers', ['password_hash' => Security::hashPassword($new)], 'id = ?', [$customerId]);
        return ['ok' => true, 'message' => 'Mot de passe modifié.'];
    }
}
