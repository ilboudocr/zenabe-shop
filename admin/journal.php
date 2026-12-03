<?php
/** Journal des actions administratives et file des notifications. */
require_once __DIR__ . '/_bootstrap.php';

use App\Services\Database;
use App\Services\NotificationService;

$admin = current_admin();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    csrf_check();
    if (post('action') === 'retry') {
        $status = NotificationService::dispatch((int) post('notification_id'));
        flash($status === 'sent' ? 'success' : 'warning', 'Résultat de la tentative : ' . $status . '.');
        redirect('admin/journal.php#notifications');
    }
}

admin_page('admin/journal', [
    'logs' => Database::fetchAll(
        'SELECT l.*, a.full_name AS admin_name FROM admin_logs l
         LEFT JOIN admins a ON a.id = l.admin_id
         ORDER BY l.created_at DESC, l.id DESC LIMIT 150'
    ),
    'notifications' => Database::fetchAll('SELECT * FROM notifications ORDER BY created_at DESC, id DESC LIMIT 80'),
], ['title' => 'Journal', 'active' => 'journal']);
