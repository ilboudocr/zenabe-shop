<?php
declare(strict_types=1);

namespace App\Services;

use App\Models\Order;
use RuntimeException;

/**
 * Paiements Mobile Money (Orange Money / Moov Money) et paiement à la livraison.
 *
 * Principe de sécurité : un paiement n'est JAMAIS marqué « payé » automatiquement.
 * Le client déclare une transaction, l'administratrice vérifie auprès de l'opérateur
 * puis confirme manuellement. L'architecture permet de brancher plus tard une API
 * officielle (webhook) dans confirmFromProvider().
 */
final class PaymentService
{
    public static function forOrder(int $orderId): ?array
    {
        return Database::fetch('SELECT * FROM payments WHERE order_id = ? ORDER BY id DESC LIMIT 1', [$orderId]);
    }

    /** Le client déclare avoir payé : enregistre la référence de transaction. */
    public static function declareReference(string $orderNumber, string $phone, string $reference, ?string $note = null): array
    {
        $order = Order::findByNumber($orderNumber);
        if (!$order) {
            throw new RuntimeException('Commande introuvable.');
        }
        if ($order['payment_method'] === 'cod') {
            throw new RuntimeException('Cette commande est réglée à la livraison.');
        }
        if ($order['payment_status'] === 'paid') {
            return ['ok' => true, 'message' => 'Cette commande est déjà réglée. Merci !'];
        }

        $reference = trim($reference);
        if (mb_strlen($reference) < 4) {
            throw new RuntimeException('La référence de transaction est trop courte.');
        }

        $existing = self::forOrder((int) $order['id']);
        $data = [
            'transaction_reference' => $reference,
            'payer_phone'           => $phone,
            'customer_note'         => $note,
            'status'                => 'awaiting_confirmation',
        ];

        if ($existing) {
            Database::update('payments', $data, 'id = ?', [(int) $existing['id']]);
        } else {
            $data['order_id'] = (int) $order['id'];
            $data['method'] = $order['payment_method'];
            $data['amount'] = (float) $order['total_amount'];
            Database::insert('payments', $data);
        }

        Database::update('orders', ['payment_status' => 'pending'], 'id = ?', [(int) $order['id']]);
        Database::insert('order_status_history', [
            'order_id' => (int) $order['id'],
            'status'   => $order['status'],
            'note'     => 'Paiement déclaré par le client (réf. ' . $reference . ')',
        ]);

        $adminPhone = setting('whatsapp', setting('phone', ''));
        if ($adminPhone) {
            $id = NotificationService::queue('whatsapp', $adminPhone,
                'Paiement à vérifier - ' . $order['order_number'],
                "Le client {$order['customer_name']} ({$phone}) a déclaré un paiement "
                . payment_method_label((string) $order['payment_method']) . " de " . money((float) $order['total_amount'])
                . ".\nRéférence : {$reference}\nÀ vérifier avant confirmation.",
                'order', (int) $order['id']);
            NotificationService::dispatch($id);
        }

        Logger::file('payments', 'Déclaration de paiement ' . $order['order_number'] . ' réf ' . $reference);
        return ['ok' => true, 'message' => 'Merci ! Votre paiement est en attente de vérification.'];
    }

    /** Confirmation manuelle par l'administratrice après vérification. */
    public static function confirm(int $paymentId, int $adminId, ?string $note = null): void
    {
        $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$payment) {
            throw new RuntimeException('Paiement introuvable.');
        }

        Database::transaction(function () use ($payment, $adminId, $note): void {
            Database::update('payments', [
                'status'       => 'confirmed',
                'confirmed_by' => $adminId,
                'confirmed_at' => date('Y-m-d H:i:s'),
                'customer_note' => $note ?: $payment['customer_note'],
            ], 'id = ?', [(int) $payment['id']]);

            Database::update('orders', ['payment_status' => 'paid'], 'id = ?', [(int) $payment['order_id']]);
            Database::insert('order_status_history', [
                'order_id' => (int) $payment['order_id'],
                'status'   => (string) Database::value('SELECT status FROM orders WHERE id = ?', [(int) $payment['order_id']]),
                'note'     => 'Paiement confirmé par l\'administration',
                'admin_id' => $adminId,
            ]);
        });

        $order = Order::find((int) $payment['order_id']) ?? [];
        NotificationService::paymentEvent($order, 'Votre paiement de ' . money((float) $payment['amount'])
            . ' a été confirmé. Merci !');
        Logger::admin('payment.confirm', 'payment', $paymentId, 'Montant ' . $payment['amount']);
    }

    public static function reject(int $paymentId, int $adminId, string $reason): void
    {
        $payment = Database::fetch('SELECT * FROM payments WHERE id = ?', [$paymentId]);
        if (!$payment) {
            throw new RuntimeException('Paiement introuvable.');
        }
        Database::update('payments', [
            'status'           => 'rejected',
            'rejection_reason' => $reason,
            'confirmed_by'     => $adminId,
            'confirmed_at'     => date('Y-m-d H:i:s'),
        ], 'id = ?', [$paymentId]);
        Database::update('orders', ['payment_status' => 'unpaid'], 'id = ?', [(int) $payment['order_id']]);

        $order = Order::find((int) $payment['order_id']) ?? [];
        NotificationService::paymentEvent($order, 'Nous n\'avons pas pu vérifier votre paiement. Motif : ' . $reason
            . '. Merci de contacter la boutique.');
        Logger::admin('payment.reject', 'payment', $paymentId, $reason);
    }

    /**
     * Point d'entrée prévu pour une intégration API officielle (webhook opérateur).
     * À appeler uniquement avec une signature vérifiée par le prestataire.
     */
    public static function confirmFromProvider(string $orderNumber, string $providerReference, float $amount): bool
    {
        Logger::file('payments', 'confirmFromProvider appelé sans passerelle configurée : ' . $orderNumber);
        return false;
    }
}
