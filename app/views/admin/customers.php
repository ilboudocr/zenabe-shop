<?php /** @var array $customers @var int $total @var int $page @var int $perPage @var string $q @var ?array $detail @var array $detailOrders */
$lastPage = max(1, (int) ceil($total / $perPage)); ?>
<div class="panel">
    <div class="panel__head">
        <h2><?= (int) $total ?> client(s) enregistré(s)</h2>
        <form method="get" style="display:flex;gap:8px">
            <input type="search" name="q" value="<?= e($q) ?>" placeholder="Nom, téléphone, e-mail">
            <button class="btn btn--ghost" type="submit">Rechercher</button>
        </form>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Client</th><th>Contact</th><th>Ville</th><th>Commandes</th><th>Total dépensé</th><th>Inscription</th><th></th></tr></thead>
                <tbody>
                <?php foreach ($customers as $customer): ?>
                    <tr>
                        <td><strong><?= e($customer['first_name'] . ' ' . $customer['last_name']) ?></strong>
                            <?php if (!$customer['password_hash']): ?><br><span class="small muted">Sans compte (invité)</span><?php endif; ?>
                        </td>
                        <td class="small"><?= e($customer['phone']) ?><br><span class="muted"><?= e($customer['email'] ?: '—') ?></span></td>
                        <td class="small"><?= e($customer['city'] ?: '—') ?></td>
                        <td><?= (int) $customer['orders_count'] ?></td>
                        <td class="nowrap"><?= money((float) $customer['spent']) ?></td>
                        <td class="small muted nowrap"><?= e(fr_date($customer['created_at'])) ?></td>
                        <td><a class="btn btn--ghost btn--sm" href="<?= admin_url('clients.php?id=' . (int) $customer['id']) ?>">Fiche</a></td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$customers): ?>
                    <tr><td colspan="7" class="empty">Aucun client pour le moment.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($lastPage > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $lastPage; $i++): ?>
                    <?php if ($i === $page): ?><span class="is-current"><?= $i ?></span>
                    <?php else: ?><a href="<?= e(admin_url('clients.php?' . http_build_query(['q' => $q, 'page' => $i]))) ?>"><?= $i ?></a><?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>

<?php if ($detail): ?>
    <div class="panel">
        <div class="panel__head">
            <h2><?= e($detail['first_name'] . ' ' . $detail['last_name']) ?></h2>
            <a class="btn btn--ghost btn--sm" href="<?= admin_url('clients.php') ?>">Fermer</a>
        </div>
        <div class="panel__body">
            <div class="form-grid">
                <div><span class="label">Téléphone</span><a href="tel:<?= e(preg_replace('/\s+/', '', $detail['phone'])) ?>"><?= e($detail['phone']) ?></a></div>
                <div><span class="label">E-mail</span><?= e($detail['email'] ?: '—') ?></div>
                <div><span class="label">Adresse</span><?= e(trim(($detail['address'] ?? '') . ' ' . ($detail['quartier'] ?? '')) ?: '—') ?>, <?= e($detail['city'] ?: '') ?></div>
                <div><span class="label">Inscrit le</span><?= e(fr_date($detail['created_at'])) ?></div>
            </div>
            <h3 class="mt-2">Historique des commandes</h3>
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Commande</th><th>Date</th><th>Total</th><th>Statut</th><th></th></tr></thead>
                    <tbody>
                    <?php foreach ($detailOrders as $order): ?>
                        <tr>
                            <td><strong><?= e($order['order_number']) ?></strong></td>
                            <td class="small"><?= e(fr_date($order['created_at'])) ?></td>
                            <td class="nowrap"><?= money((float) $order['total_amount']) ?></td>
                            <td><span class="badge <?= str_replace('badge ', '', order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                            <td><a class="btn btn--ghost btn--sm" href="<?= admin_url('commande.php?id=' . (int) $order['id']) ?>">Voir</a></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$detailOrders): ?>
                        <tr><td colspan="5" class="empty">Aucune commande.</td></tr>
                    <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
<?php endif; ?>
