<?php
/** @var array $stats @var array $sales @var array $lastOrders @var array $lowStock @var array $chartLabels @var array $chartValues */
$maxSale = max(1, max($chartValues ?: [1]));
?>
<div class="cards">
    <div class="stat-card stat-card--gold">
        <div class="stat-card__label">Chiffre d'affaires</div>
        <div class="stat-card__value"><?= money($stats['revenue']) ?></div>
        <div class="stat-card__hint">Commandes non annulées</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Montants encaissés</div>
        <div class="stat-card__value"><?= money($stats['collected']) ?></div>
        <div class="stat-card__hint">Paiements confirmés</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">En attente de paiement</div>
        <div class="stat-card__value"><?= money($stats['pending_payment']) ?></div>
        <div class="stat-card__hint"><?= (int) $stats['payments_awaiting'] ?> paiement(s) à vérifier</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Commandes</div>
        <div class="stat-card__value"><?= (int) $stats['orders_total'] ?></div>
        <div class="stat-card__hint"><?= (int) $stats['orders_pending'] ?> en attente · <?= (int) $stats['orders_delivered'] ?> livrées</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Clients</div>
        <div class="stat-card__value"><?= (int) $stats['customers'] ?></div>
        <div class="stat-card__hint">Comptes créés</div>
    </div>
    <div class="stat-card <?= $stats['products_out'] > 0 ? 'stat-card--alert' : '' ?>">
        <div class="stat-card__label">Produits en rupture</div>
        <div class="stat-card__value"><?= (int) $stats['products_out'] ?></div>
        <div class="stat-card__hint"><?= (int) $stats['products_low'] ?> en stock faible</div>
    </div>
</div>

<div class="panel">
    <div class="panel__head">
        <div>
            <h2>Évolution des ventes</h2>
            <span class="small muted">14 derniers jours — <?= money($stats['today_revenue']) ?> aujourd'hui, <?= money($stats['month_revenue']) ?> ce mois</span>
        </div>
        <a class="btn btn--ghost btn--sm" href="<?= admin_url('statistiques.php') ?>">Rapports détaillés</a>
    </div>
    <div class="panel__body">
        <div class="chart-box">
            <canvas id="salesChart" height="120"></canvas>
        </div>
        <noscript>
            <table class="data">
                <thead><tr><th>Jour</th><th>Commandes</th><th>Montant</th></tr></thead>
                <tbody><?php foreach ($sales as $day): ?>
                    <tr><td><?= e($day['label']) ?></td><td><?= (int) $day['orders'] ?></td><td><?= money($day['total']) ?></td></tr>
                <?php endforeach; ?></tbody>
            </table>
        </noscript>
    </div>
</div>

<div class="split split--2">
    <div class="panel">
        <div class="panel__head">
            <h2>Dernières commandes</h2>
            <a class="btn btn--ghost btn--sm" href="<?= admin_url('commandes.php') ?>">Toutes les commandes</a>
        </div>
        <div class="panel__body panel__body--flush">
            <?php if (!$lastOrders): ?>
                <p class="empty">Aucune commande pour le moment.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Commande</th><th>Client</th><th>Total</th><th>Statut</th><th>Date</th></tr></thead>
                        <tbody>
                        <?php foreach ($lastOrders as $order): ?>
                            <tr>
                                <td><a href="<?= admin_url('commande.php?id=' . (int) $order['id']) ?>"><strong><?= e($order['order_number']) ?></strong></a></td>
                                <td><?= e($order['customer_name']) ?><br><span class="small muted"><?= e($order['phone']) ?></span></td>
                                <td class="nowrap"><?= money((float) $order['total_amount']) ?></td>
                                <td><span class="badge <?= str_replace('badge ', '', order_status_badge($order['status'])) ?>"><?= e(order_status_label($order['status'])) ?></span></td>
                                <td class="small muted nowrap"><?= e(fr_date($order['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <div class="panel">
        <div class="panel__head">
            <h2>Alertes de stock</h2>
            <a class="btn btn--ghost btn--sm" href="<?= admin_url('stocks.php') ?>">Gérer</a>
        </div>
        <div class="panel__body panel__body--flush">
            <?php if (!$lowStock): ?>
                <p class="empty">Tous les stocks sont au-dessus du seuil d'alerte.</p>
            <?php else: ?>
                <div class="table-wrap">
                    <table class="data">
                        <thead><tr><th>Produit</th><th>Stock</th></tr></thead>
                        <tbody>
                        <?php foreach (array_slice($lowStock, 0, 8) as $product): ?>
                            <tr>
                                <td><a href="<?= admin_url('produit-edit.php?id=' . (int) $product['id']) ?>"><?= e($product['name']) ?></a>
                                    <br><span class="small muted"><?= e($product['reference']) ?></span></td>
                                <td><span class="badge <?= (int) $product['stock_quantity'] <= 0 ? 'badge--danger' : 'badge--warning' ?>">
                                    <?= (int) $product['stock_quantity'] ?> restant(s)</span></td>
                            </tr>
                        <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        var canvas = document.getElementById('salesChart');
        if (!canvas || typeof Chart === 'undefined') return;
        new Chart(canvas, {
            type: 'line',
            data: {
                labels: <?= json_encode($chartLabels, JSON_UNESCAPED_UNICODE) ?>,
                datasets: [{
                    label: 'Ventes (FCFA)',
                    data: <?= json_encode(array_map('floatval', $chartValues)) ?>,
                    borderColor: '#511F32',
                    backgroundColor: 'rgba(198,165,106,.18)',
                    borderWidth: 2,
                    fill: true,
                    tension: .35,
                    pointBackgroundColor: '#C6A56A',
                    pointRadius: 3
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: { legend: { display: false } },
                scales: {
                    y: { beginAtZero: true, grid: { color: '#EFE7DC' }, ticks: { callback: function (v) { return new Intl.NumberFormat('fr-FR').format(v); } } },
                    x: { grid: { display: false } }
                }
            }
        });
    })();
</script>
