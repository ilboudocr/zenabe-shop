<?php /** @var array $logs @var array $notifications */ ?>
<div class="panel" id="notifications">
    <div class="panel__head">
        <h2>Notifications</h2>
        <span class="small muted">Aucun envoi n'est simulé : un canal non configuré reste en « skipped »</span>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Date</th><th>Canal</th><th>Destinataire</th><th>Sujet</th><th>Statut</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($notifications as $notification): ?>
                    <tr>
                        <td class="small muted nowrap"><?= e(fr_datetime($notification['created_at'])) ?></td>
                        <td class="small"><?= e($notification['channel']) ?></td>
                        <td class="small"><?= e($notification['recipient'] ?: '—') ?></td>
                        <td class="small"><?= e(excerpt($notification['subject'], 50)) ?>
                            <?php if ($notification['error_message']): ?>
                                <br><span class="muted" style="font-size:.74rem"><?= e($notification['error_message']) ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge <?= match ($notification['status']) {
                                'sent' => 'badge--success', 'failed' => 'badge--danger',
                                'skipped' => 'badge--muted', default => 'badge--warning' } ?>">
                                <?= e($notification['status']) ?>
                            </span>
                        </td>
                        <td class="right">
                            <?php if ($notification['status'] !== 'sent'): ?>
                                <form method="post">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="action" value="retry">
                                    <input type="hidden" name="notification_id" value="<?= (int) $notification['id'] ?>">
                                    <button class="btn btn--ghost btn--sm" type="submit">Réessayer</button>
                                </form>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$notifications): ?>
                    <tr><td colspan="6" class="empty">Aucune notification enregistrée.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel__head"><h2>Journal des actions</h2></div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Date</th><th>Administrateur</th><th>Action</th><th>Objet</th><th>Détails</th><th>IP</th></tr></thead>
                <tbody>
                <?php foreach ($logs as $log): ?>
                    <tr>
                        <td class="small muted nowrap"><?= e(fr_datetime($log['created_at'])) ?></td>
                        <td class="small"><?= e($log['admin_name'] ?: 'Système') ?></td>
                        <td class="small"><strong><?= e($log['action']) ?></strong></td>
                        <td class="small muted"><?= e(($log['entity_type'] ?: '') . ($log['entity_id'] ? ' #' . (int) $log['entity_id'] : '')) ?></td>
                        <td class="small muted"><?= e(excerpt($log['details'], 60)) ?></td>
                        <td class="small muted"><?= e($log['ip_address']) ?></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$logs): ?>
                    <tr><td colspan="6" class="empty">Aucune action enregistrée.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
