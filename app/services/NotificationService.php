<?php
declare(strict_types=1);

namespace App\Services;

/**
 * File de notifications extensible (e-mail, WhatsApp, SMS, interne).
 *
 * IMPORTANT : aucune notification n'est marquée « envoyée » sans un transport
 * réellement configuré et un appel réussi. Si aucun service n'est connecté,
 * la notification est enregistrée avec le statut « skipped » et la raison.
 * Cela évite de simuler un envoi qui n'a pas eu lieu.
 */
final class NotificationService
{
    public static function queue(string $channel, ?string $recipient, string $subject, string $body,
                                 ?string $refType = null, ?int $refId = null): int
    {
        return Database::insert('notifications', [
            'channel'        => $channel,
            'recipient'      => $recipient,
            'subject'        => mb_substr($subject, 0, 200),
            'body'           => $body,
            'status'         => 'pending',
            'reference_type' => $refType,
            'reference_id'   => $refId,
        ]);
    }

    /** Tente l'envoi et met à jour le statut réel. */
    public static function dispatch(int $notificationId): string
    {
        $notification = Database::fetch('SELECT * FROM notifications WHERE id = ?', [$notificationId]);
        if (!$notification) {
            return 'failed';
        }
        if ($notification['status'] === 'sent') {
            return 'sent';
        }

        [$status, $error] = match ($notification['channel']) {
            'internal' => ['sent', null],
            'email'    => self::sendEmail($notification),
            'whatsapp' => self::sendWhatsApp($notification),
            default    => ['skipped', 'Canal non pris en charge.'],
        };

        Database::update('notifications', [
            'status'        => $status,
            'error_message' => $error,
            'sent_at'       => $status === 'sent' ? date('Y-m-d H:i:s') : null,
        ], 'id = ?', [$notificationId]);

        return $status;
    }

    /** @return array{0:string,1:?string} */
    private static function sendEmail(array $notification): array
    {
        $cfg = config('mail', []);
        if (empty($cfg['enabled']) || empty($cfg['host']) || empty($notification['recipient'])) {
            return ['skipped', 'Aucun service e-mail configuré (config/config.php → mail).'];
        }

        $headers = [
            'MIME-Version: 1.0',
            'Content-Type: text/plain; charset=UTF-8',
            'From: ' . ($cfg['from_name'] ?? 'ZENABE SHOP') . ' <' . ($cfg['from_email'] ?? 'no-reply@localhost') . '>',
        ];

        $ok = @mail((string) $notification['recipient'], (string) $notification['subject'],
            (string) $notification['body'], implode("\r\n", $headers));

        return $ok ? ['sent', null] : ['failed', 'Le transport e-mail a refusé le message.'];
    }

    /** @return array{0:string,1:?string} */
    private static function sendWhatsApp(array $notification): array
    {
        $cfg = config('whatsapp', []);
        if (empty($cfg['enabled']) || empty($cfg['api_url']) || empty($cfg['token']) || empty($notification['recipient'])) {
            return ['skipped', 'Aucune API WhatsApp configurée (config/config.php → whatsapp).'];
        }
        if (!function_exists('curl_init')) {
            return ['failed', 'Extension cURL indisponible sur le serveur.'];
        }

        $payload = [
            'messaging_product' => 'whatsapp',
            'to'                => preg_replace('/\D+/', '', (string) $notification['recipient']),
            'type'              => 'text',
            'text'              => ['body' => (string) $notification['body']],
        ];
        if (!empty($cfg['phone_id'])) {
            $payload['phone_number_id'] = $cfg['phone_id'];
        }

        $ch = curl_init((string) $cfg['api_url']);
        curl_setopt_array($ch, [
            CURLOPT_POST           => true,
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_TIMEOUT        => 15,
            CURLOPT_HTTPHEADER     => ['Authorization: Bearer ' . $cfg['token'], 'Content-Type: application/json'],
            CURLOPT_POSTFIELDS     => json_encode($payload),
        ]);
        $response = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $curlError = curl_error($ch);
        curl_close($ch);

        if ($response === false) {
            return ['failed', 'Erreur réseau : ' . $curlError];
        }
        if ($code >= 200 && $code < 300) {
            return ['sent', null];
        }
        return ['failed', 'Réponse HTTP ' . $code . ' : ' . mb_substr((string) $response, 0, 200)];
    }

    // -----------------------------------------------------------------
    // Modèles de messages métier
    // -----------------------------------------------------------------
    public static function orderConfirmation(array $order): void
    {
        $subject = 'Commande ' . $order['order_number'] . ' enregistrée';
        $body = "Bonjour {$order['customer_name']},\n\n"
            . "Votre commande {$order['order_number']} a bien été enregistrée.\n"
            . 'Montant total : ' . money((float) $order['total_amount']) . "\n"
            . 'Mode de paiement : ' . payment_method_label($order['payment_method']) . "\n\n"
            . 'Merci pour votre confiance.' . "\n" . setting('shop_name', 'ZENABE SHOP');

        if (!empty($order['email'])) {
            $id = self::queue('email', $order['email'], $subject, $body, 'order', (int) $order['id']);
            self::dispatch($id);
        }
        $id = self::queue('whatsapp', $order['phone'], $subject, $body, 'order', (int) $order['id']);
        self::dispatch($id);
    }

    public static function newOrderAlert(array $order): void
    {
        $adminPhone = setting('whatsapp', setting('phone', ''));
        $subject = 'Nouvelle commande ' . $order['order_number'];
        $body = "Nouvelle commande : {$order['order_number']}\n"
            . "Client : {$order['customer_name']} ({$order['phone']})\n"
            . 'Ville : ' . $order['city'] . "\n"
            . 'Total : ' . money((float) $order['total_amount']) . "\n"
            . 'Paiement : ' . payment_method_label($order['payment_method']);

        $id = self::queue('internal', null, $subject, $body, 'order', (int) $order['id']);
        self::dispatch($id);

        if ($adminPhone) {
            $id = self::queue('whatsapp', $adminPhone, $subject, $body, 'order', (int) $order['id']);
            self::dispatch($id);
        }
    }

    public static function statusChange(array $order, string $status): void
    {
        $subject = 'Commande ' . $order['order_number'] . ' : ' . order_status_label($status);
        $body = "Bonjour {$order['customer_name']},\n\n"
            . "Le statut de votre commande {$order['order_number']} est désormais : "
            . order_status_label($status) . ".\n\n" . setting('shop_name', 'ZENABE SHOP');

        if (!empty($order['email'])) {
            $id = self::queue('email', $order['email'], $subject, $body, 'order', (int) $order['id']);
            self::dispatch($id);
        }
        $id = self::queue('whatsapp', $order['phone'], $subject, $body, 'order', (int) $order['id']);
        self::dispatch($id);
    }

    public static function paymentEvent(array $order, string $message): void
    {
        $subject = 'Paiement commande ' . $order['order_number'];
        if (!empty($order['email'])) {
            $id = self::queue('email', $order['email'], $subject, $message, 'order', (int) $order['id']);
            self::dispatch($id);
        }
        $id = self::queue('whatsapp', $order['phone'], $subject, $message, 'order', (int) $order['id']);
        self::dispatch($id);
    }
}
