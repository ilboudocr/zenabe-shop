<?php
/** Formulaire de contact : enregistre le message et notifie la boutique. */
require_once dirname(__DIR__) . '/includes/bootstrap.php';

use App\Services\Database;
use App\Services\NotificationService;
use App\Services\Validator;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    $data = ['name' => post('name'), 'phone' => post('phone'), 'email' => post('email'),
        'subject' => post('subject'), 'message' => post('message')];

    $errors = Validator::validate($data, [
        'name' => 'required|max:120', 'phone' => 'required|phone', 'email' => 'email|max:180',
        'subject' => 'max:150', 'message' => 'required|min:10|max:1500',
    ], ['name' => 'Nom', 'phone' => 'Téléphone', 'email' => 'E-mail', 'subject' => 'Sujet', 'message' => 'Message']);

    if (!$errors) {
        Database::insert('notifications', [
            'channel'   => 'internal',
            'recipient' => $data['email'] ?: $data['phone'],
            'subject'   => 'Message de contact : ' . ($data['subject'] ?: 'sans sujet'),
            'body'      => "De : {$data['name']} ({$data['phone']})\n\n{$data['message']}",
            'status'    => 'sent',
            'sent_at'   => date('Y-m-d H:i:s'),
        ]);
        NotificationService::newOrderAlert([
            'order_number' => 'CONTACT', 'customer_name' => $data['name'], 'phone' => $data['phone'],
            'city' => '—', 'total_amount' => 0, 'payment_method' => 'cod', 'id' => 0,
        ]);
        clear_old();
        flash('success', 'Merci ! Votre message a bien été enregistré. Nous vous répondrons rapidement.');
        redirect('contact.php');
    }
    keep_old($data);
}

page('shop/contact', ['errors' => $errors ?: errors()], [
    'title'       => 'Contact — ' . setting('shop_name', 'ZENABE SHOP'),
    'description' => 'Contactez ZENABE SHOP : téléphone, WhatsApp, e-mail et adresse à Ouagadougou.',
    'body_class'  => 'page-contact',
]);
