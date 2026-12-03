<?php
/** Validation de commande (checkout). */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Models\Coupon;
use App\Services\Auth;
use App\Services\Cart;
use App\Services\DeliveryService;
use App\Services\OrderService;
use App\Services\Validator;

$items = Cart::items();
if (!$items) {
    flash('info', 'Votre panier est vide : ajoutez un article avant de commander.');
    redirect('panier.php');
}

$customer = Auth::customer();
$subtotal = array_sum(array_map(static fn ($i) => (float) $i['line_total'], $items));
$coupon = Coupon::evaluate($_SESSION['coupon'] ?? null, $subtotal);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();

    $data = [
        'name'           => post('name'),
        'phone'          => post('phone'),
        'email'          => post('email'),
        'city'           => post('city'),
        'quartier'       => post('quartier'),
        'address'        => post('address'),
        'notes'          => post('notes'),
        'zone_id'        => post('zone_id'),
        'payment_method' => post('payment_method', 'cod'),
    ];

    $errors = Validator::validate($data, [
        'name'           => 'required|min:3|max:160',
        'phone'          => 'required|phone',
        'email'          => 'email|max:180',
        'city'           => 'required|max:80',
        'quartier'       => 'max:120',
        'address'        => 'required|min:5|max:255',
        'notes'          => 'max:500',
        'zone_id'        => 'required|int',
        'payment_method' => 'required|in:cod,orange_money,moov_money',
    ], ['name' => 'Nom complet', 'phone' => 'Téléphone', 'email' => 'E-mail', 'city' => 'Ville',
        'quartier' => 'Quartier', 'address' => 'Adresse de livraison', 'notes' => 'Instructions',
        'zone_id' => 'Zone de livraison', 'payment_method' => 'Mode de paiement']);

    if (!DeliveryService::zone((int) $data['zone_id'])) {
        $errors['zone_id'] = 'Merci de choisir une zone de livraison valide.';
    }

    if ($errors) {
        set_errors($errors);
        keep_old($data);
        redirect('commande.php');
    }

    try {
        $result = OrderService::create(
            $data,
            $items,
            (string) $data['payment_method'],
            (int) $data['zone_id'],
            $_SESSION['coupon'] ?? null,
            $customer ? (int) $customer['id'] : null
        );

        Cart::clear();
        unset($_SESSION['coupon']);
        clear_old();
        $_SESSION['last_order'] = $result['order']['order_number'];

        redirect('confirmation.php?numero=' . urlencode($result['order']['order_number']));
    } catch (Throwable $e) {
        set_errors(['global' => $e->getMessage()]);
        keep_old($data);
        redirect('commande.php');
    }
}

page('shop/checkout', [
    'items'    => $items,
    'subtotal' => $subtotal,
    'zones'    => DeliveryService::zones(),
    'coupon'   => $coupon,
    'customer' => $customer,
    'errors'   => errors(),
], [
    'title'       => 'Finaliser ma commande — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Renseignez vos coordonnées de livraison et choisissez votre mode de paiement.',
    'body_class'  => 'page-checkout',
]);
