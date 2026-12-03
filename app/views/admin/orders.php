<?php
/** @var array $result @var array $filters */
$query = array_filter($filters, static fn ($v) => $v !== '' && $v !== null);
?>
<div class="panel">
    <div class="panel__head">
        <h2><?= (int) $result['total'] ?> commande(s)</h2>
        <div class="row-actions">
            <a class="btn btn--ghost btn--sm" href="<?= e(admin_url('export.php?type=commandes&' . http_build_query($query))) ?>">Exporter (CSV)</a>
            <a class="btn btn--ghost btn--sm" href="<?= admin_url('paiements.php') ?>">Paiements à vérifier</a>
        </div>
    </div>
    <div class="panel__body">
        <form class="toolbar" method="get" action="<?= admin_url('commandes.php') ?>">
            <div class="field" style="flex:1;min-width:200px">
                <label for="q">Recherche</label>
                <input id="q" type="search" name="q" value="<?= e($filters['q']) ?>" placeholder="N° commande, client, téléphone">
            </div>
            <div class="field">
                <label for="statut">Statut</label>
                <select id="statut" name="statut">
                    <option value="">Tous</option>
                    <?php foreach (\App\Models\Order::STATUSES as $status): ?>
                        <option value="<?= e($status) ?>" <?= $filters['status'] === $status ? 'selected' : '' ?>><?= e(order_status_label($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field">
                <label for="paiement">Paiement</label>
                <select id="paiement" name="paiement">
                    <option value="">Tous</option>
                    <?php foreach (['unpaid', 'pending', 'paid', 'refunded', 'failed'] as $status): ?>
                        <option value="<?= e($status) ?>" <?= $filters['payment_status'] === $status ? 'selected' : '' ?>><?= e(payment_status_label($status)) ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="field"><label for="du">Du</label><input id="du" type="date" name="du" value="<?= e($filters['from']) ?>"></div>
            <div class="field"><label for="au">Au</label><input id="au" type="date" name="au" value="<?= e($filters['to']) ?>"></div>
            <button class="btn btn--primary" type="submit">Filtrer</button>
            <a class="btn btn--ghost" href="<?= admin_url('commandes.php') ?>">Réinitialiser</a>
        </form>
    </div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead>
                <tr><th>Commande</th><th>Client</th><th>Total</th><th>Paiement</th><th>Statut</th><th>Date</th><th class="right">Actions</th></tr>
                </thead>
                <tbody>
                <?php foreach ($result['items'] as $order): ?>
                    <tr>
                        <td><a href="<?= admin_url('commande.php?id=' . (int) $order['id']) ?>"><strong><?= e($order['order_number']) ?></strong></a></td>
                        <td>
                            <?= e($order['customer_name']) ?><br>
                            <span class="small muted"><?= e($order['phone']) ?> · <?= e($order['city']) ?></span>
                        </td>
                        <td class="nowrap"><strong><?= money((float) $order['total_amount']) ?></strong></td>
                        <td>
                            <span class="badge <?= str_replace('badge ', '', payment_status_badge($order['payment_status'])) ?>"><?= e(payment_status_label($order['payment_status'])) ?></span><br>
                            <span class="small muted"><?= e(payment_method_label($order['payment_method'])) ?></span>
                        </td>
                        <td><span class="badge <?= str_replace('badge ', '', order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                        <td class="small muted nowrap"><?= e(fr_date($order['created_at'])) ?><br><?= e(date('H:i', strtotime((string) $order['created_at']))) ?></td>
                        <td class="right">
                            <div class="row-actions" style="justify-content:flex-end">
                                <a class="btn btn--ghost btn--sm" href="<?= admin_url('commande.php?id=' . (int) $order['id']) ?>">Détail</a>
                                <form method="post" style="display:flex;gap:4px">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="order_id" value="<?= (int) $order['id'] ?>">
                                    <select name="status" style="width:auto;padding:4px 6px;font-size:.78rem">
                                        <?php foreach (\App\Models\Order::STATUSES as $status): ?>
                                            <option value="<?= e($status) ?>" <?= $order['status'] === $status ? 'selected' : '' ?>><?= e(order_status_label($status)) ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <button class="btn btn--sm btn--primary" type="submit">OK</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endforeach; ?>
                <?php if (!$result['items']): ?>
                    <tr><td colspan="7" class="empty">Aucune commande ne correspond à ces critères.</td></tr>
                <?php endif; ?>
                </tbody>
            </table>
        </div>
        <?php if ($result['last_page'] > 1): ?>
            <nav class="pagination">
                <?php for ($i = 1; $i <= $result['last_page']; $i++): ?>
                    <?php if ($i === (int) $result['page']): ?><span class="is-current"><?= $i ?></span>
                    <?php else: ?>
                        <a href="<?= e(admin_url('commandes.php?' . http_build_query(array_merge($query, ['page' => $i])))) ?>"><?= $i ?></a>
                    <?php endif; ?>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </div>
</div>
