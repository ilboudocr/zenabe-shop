<?php
/** @var array $finance @var string $from @var string $to @var int $year @var array $daily @var array $monthly @var array $topProducts @var array $methods @var array $statuses */
?>
<div class="panel no-print">
    <div class="panel__body">
        <form class="toolbar" method="get" action="<?= admin_url('statistiques.php') ?>" style="margin:0">
            <div class="field"><label for="du">Du</label><input id="du" type="date" name="du" value="<?= e($from) ?>"></div>
            <div class="field"><label for="au">Au</label><input id="au" type="date" name="au" value="<?= e($to) ?>"></div>
            <div class="field"><label for="annee">Année (mensuel)</label>
                <input id="annee" type="number" name="annee" min="2020" max="2100" value="<?= (int) $year ?>"></div>
            <button class="btn btn--primary" type="submit">Actualiser</button>
            <a class="btn btn--ghost" href="<?= e(admin_url('export.php?type=commandes&du=' . urlencode($from) . '&au=' . urlencode($to))) ?>">Exporter la période</a>
        </form>
    </div>
</div>

<div class="cards">
    <div class="stat-card stat-card--gold">
        <div class="stat-card__label">Chiffre d'affaires</div>
        <div class="stat-card__value"><?= money($finance['revenue']) ?></div>
        <div class="stat-card__hint"><?= (int) $finance['orders'] ?> commande(s) sur la période</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Encaissé</div>
        <div class="stat-card__value"><?= money($finance['collected']) ?></div>
        <div class="stat-card__hint"><?= (int) $finance['paid_orders'] ?> commande(s) payée(s)</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Reste à encaisser</div>
        <div class="stat-card__value"><?= money($finance['pending']) ?></div>
        <div class="stat-card__hint"><?= (int) $finance['unpaid_orders'] ?> commande(s) non payée(s)</div>
    </div>
    <div class="stat-card">
        <div class="stat-card__label">Frais de livraison facturés</div>
        <div class="stat-card__value"><?= money($finance['delivery_fees']) ?></div>
        <div class="stat-card__hint">Remises accordées : <?= money($finance['discounts']) ?></div>
    </div>
</div>

<div class="alert alert--info">
    <strong>Chiffre d'affaires ≠ bénéfice.</strong> Aucun coût d'achat n'étant enregistré dans la base, le système n'affiche pas de marge.
    Pour obtenir un bénéfice réel, il faudra saisir les prix d'achat et les charges d'exploitation.
</div>

<div class="split split--2">
    <div class="panel">
        <div class="panel__head"><h2>Ventes journalières</h2></div>
        <div class="panel__body">
            <?php if ($daily): ?>
                <div class="chart-box"><canvas id="dailyChart"></canvas></div>
            <?php else: ?>
                <p class="empty">Aucune vente enregistrée sur cette période.</p>
            <?php endif; ?>
        </div>
    </div>
    <div class="panel">
        <div class="panel__head"><h2>Répartition par mode de paiement</h2></div>
        <div class="panel__body panel__body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Mode</th><th>Commandes</th><th>Montant</th></tr></thead>
                    <tbody>
                    <?php foreach ($methods as $method): ?>
                        <tr><td><?= e(payment_method_label($method['payment_method'])) ?></td>
                            <td><?= (int) $method['orders'] ?></td>
                            <td class="nowrap"><?= money((float) $method['total']) ?></td></tr>
                    <?php endforeach; ?>
                    <?php if (!$methods): ?><tr><td colspan="3" class="empty">Aucune donnée.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="split split--2">
    <div class="panel">
        <div class="panel__head"><h2>Évolution mensuelle <?= (int) $year ?></h2></div>
        <div class="panel__body"><div class="chart-box"><canvas id="monthlyChart"></canvas></div></div>
    </div>
    <div class="panel">
        <div class="panel__head"><h2>Produits les plus vendus</h2></div>
        <div class="panel__body panel__body--flush">
            <div class="table-wrap">
                <table class="data">
                    <thead><tr><th>Produit</th><th>Qté vendue</th><th>Montant</th></tr></thead>
                    <tbody>
                    <?php foreach ($topProducts as $product): ?>
                        <tr>
                            <td><?= e($product['product_name']) ?><br><span class="small muted"><?= e($product['product_reference'] ?: '') ?></span></td>
                            <td><?= (int) $product['qty'] ?></td>
                            <td class="nowrap"><?= money((float) $product['total']) ?></td>
                        </tr>
                    <?php endforeach; ?>
                    <?php if (!$topProducts): ?><tr><td colspan="3" class="empty">Aucune vente enregistrée.</td></tr><?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="panel">
    <div class="panel__head"><h2>Répartition des commandes par statut (période)</h2></div>
    <div class="panel__body panel__body--flush">
        <div class="table-wrap">
            <table class="data">
                <thead><tr><th>Statut</th><th>Nombre</th></tr></thead>
                <tbody>
                <?php foreach ($statuses as $status): ?>
                    <tr><td><?= e(order_status_label($status['status'])) ?></td><td><?= (int) $status['total'] ?></td></tr>
                <?php endforeach; ?>
                <?php if (!$statuses): ?><tr><td colspan="2" class="empty">Aucune commande sur la période.</td></tr><?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.1/dist/chart.umd.min.js"></script>
<script>
    (function () {
        if (typeof Chart === 'undefined') return;
        var dailyCanvas = document.getElementById('dailyChart');
        if (dailyCanvas) {
            new Chart(dailyCanvas, {
                type: 'bar',
                data: {
                    labels: <?= json_encode(array_map(static fn ($r) => date('d/m', strtotime($r['day'])), $daily)) ?>,
                    datasets: [{ label: 'Ventes (FCFA)', data: <?= json_encode(array_map(static fn ($r) => (float) $r['total'], $daily)) ?>,
                        backgroundColor: '#511F32', borderRadius: 3 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return new Intl.NumberFormat('fr-FR').format(v); } } }, x: { grid: { display: false } } } }
            });
        }
        var monthlyCanvas = document.getElementById('monthlyChart');
        if (monthlyCanvas) {
            new Chart(monthlyCanvas, {
                type: 'line',
                data: {
                    labels: <?= json_encode(array_column($monthly, 'label')) ?>,
                    datasets: [{ label: 'Ventes (FCFA)', data: <?= json_encode(array_map(static fn ($m) => (float) $m['total'], $monthly)) ?>,
                        borderColor: '#C6A56A', backgroundColor: 'rgba(81,31,50,.12)', fill: true, tension: .35, borderWidth: 2 }]
                },
                options: { responsive: true, maintainAspectRatio: false, plugins: { legend: { display: false } },
                    scales: { y: { beginAtZero: true, ticks: { callback: function (v) { return new Intl.NumberFormat('fr-FR').format(v); } } }, x: { grid: { display: false } } } }
            });
        }
    })();
</script>
