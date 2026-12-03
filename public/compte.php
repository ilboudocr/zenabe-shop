<?php
/** Espace client : inscription, connexion, profil, commandes, mot de passe. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Order;
use App\Services\Auth;
use App\Services\Database;
use App\Services\Validator;

$action = (string) ($_GET['action'] ?? 'profil');
$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    switch ($action) {
        case 'connexion':
            $result = Auth::attemptCustomer((string) post('identifier'), (string) post('password'));
            if ($result['ok']) {
                flash('success', $result['message']);
                redirect('compte.php');
            }
            $errors['global'] = $result['message'];
            break;

        case 'inscription':
            $data = [
                'first_name' => post('first_name'), 'last_name' => post('last_name'),
                'phone' => post('phone'), 'email' => post('email'), 'city' => post('city'),
                'quartier' => post('quartier'), 'address' => post('address'),
                'password' => (string) ($_POST['password'] ?? ''),
            ];
            $errors = Validator::validate($data, [
                'first_name' => 'required|max:80', 'last_name' => 'required|max:80',
                'phone' => 'required|phone', 'email' => 'email|max:180',
                'city' => 'max:80', 'password' => 'required|password',
            ], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'phone' => 'Téléphone',
                'email' => 'E-mail', 'city' => 'Ville', 'password' => 'Mot de passe']);

            if (($_POST['password'] ?? '') !== ($_POST['password_confirm'] ?? '')) {
                $errors['password_confirm'] = 'Les deux mots de passe ne correspondent pas.';
            }
            if (!$errors) {
                $result = Auth::register($data);
                if ($result['ok']) {
                    clear_old();
                    flash('success', $result['message'] . ' Vous pouvez maintenant commander.');
                    redirect('compte.php');
                }
                $errors['phone'] = $result['message'];
            }
            keep_old($data);
            break;

        case 'profil':
            $customer = Auth::requireCustomer();
            $data = ['first_name' => post('first_name'), 'last_name' => post('last_name'),
                'phone' => post('phone'), 'email' => post('email'), 'city' => post('city'),
                'quartier' => post('quartier'), 'address' => post('address')];
            $errors = Validator::validate($data, [
                'first_name' => 'required|max:80', 'last_name' => 'required|max:80',
                'phone' => 'required|phone', 'email' => 'email|max:180',
                'city' => 'max:80', 'quartier' => 'max:120', 'address' => 'max:255',
            ], ['first_name' => 'Prénom', 'last_name' => 'Nom', 'phone' => 'Téléphone', 'email' => 'E-mail',
                'city' => 'Ville', 'quartier' => 'Quartier', 'address' => 'Adresse']);

            if (!$errors) {
                $taken = Database::value('SELECT id FROM customers WHERE phone = ? AND id <> ?',
                    [preg_replace('/\s+/', '', (string) $data['phone']), (int) $customer['id']]);
                if ($taken) {
                    $errors['phone'] = 'Ce numéro est déjà utilisé par un autre compte.';
                }
            }
            if (!$errors) {
                Database::update('customers', [
                    'first_name' => $data['first_name'], 'last_name' => $data['last_name'],
                    'phone' => preg_replace('/\s+/', '', (string) $data['phone']),
                    'email' => $data['email'] ?: null, 'city' => $data['city'] ?: null,
                    'quartier' => $data['quartier'] ?: null, 'address' => $data['address'] ?: null,
                ], 'id = ?', [(int) $customer['id']]);
                clear_old();
                flash('success', 'Vos informations ont été mises à jour.');
                redirect('compte.php');
            }
            keep_old($data);
            break;

        case 'mot-de-passe':
            $customer = Auth::requireCustomer();
            if (post('new_password') !== post('new_password_confirm')) {
                $errors['new_password'] = 'Les deux mots de passe ne correspondent pas.';
            } else {
                $result = Auth::updatePassword((int) $customer['id'], (string) post('current_password'), (string) post('new_password'));
                if ($result['ok']) {
                    flash('success', $result['message']);
                    redirect('compte.php');
                }
                $errors['new_password'] = $result['message'];
            }
            break;

        case 'deconnexion':
            Auth::logoutCustomer();
            flash('success', 'Vous êtes déconnecté(e).');
            redirect('compte.php');
    }
}

$customer = Auth::customer();

// Redirections si l'action nécessite d'être connecté
if (!$customer && in_array($action, ['profil', 'commandes', 'commande', 'mot-de-passe'], true)) {
    flash('info', 'Connectez-vous pour accéder à votre espace.');
    $action = 'connexion';
}

$orders = [];
$order = null;
if ($customer && $action === 'commandes') {
    $orders = Order::forCustomer((int) $customer['id']);
}
if ($customer && $action === 'commande') {
    $number = trim((string) ($_GET['numero'] ?? ''));
    $found = $number !== '' ? Order::findByNumber($number) : null;
    if ($found && (int) $found['customer_id'] === (int) $customer['id']) {
        $found['items'] = Order::items((int) $found['id']);
        $order = $found;
    } else {
        flash('error', 'Commande introuvable dans votre historique.');
        redirect('compte.php?action=commandes');
    }
}

$labels = ['profil' => 'Mon profil', 'connexion' => 'Connexion', 'inscription' => 'Créer un compte',
    'commandes' => 'Mes commandes', 'commande' => 'Détail de la commande', 'mot-de-passe' => 'Mot de passe'];

page('shop/account', [
    'action'   => $action,
    'customer' => $customer,
    'errors'   => $errors ?: errors(),
    'orders'   => $orders,
    'order'    => $order,
], [
    'title'       => ($labels[$action] ?? 'Mon compte') . ' — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Gérez votre compte client, vos commandes et vos informations de livraison.',
    'body_class'  => 'page-account',
]);
