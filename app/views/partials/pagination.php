<?php
/** @var array $result  @var array $params */
if (($result['last_page'] ?? 1) > 1):
    $page = (int) $result['page'];
    $last = (int) $result['last_page'];
    $start = max(1, $page - 2);
    $end = min($last, $page + 2);
?>
<nav class="pagination" aria-label="Pagination">
    <?php if ($page > 1): ?>
        <a href="<?= e(query_url($params, ['page' => $page - 1])) ?>" aria-label="Page précédente">‹</a>
    <?php endif; ?>
    <?php if ($start > 1): ?>
        <a href="<?= e(query_url($params, ['page' => 1])) ?>">1</a>
        <?php if ($start > 2): ?><span>…</span><?php endif; ?>
    <?php endif; ?>
    <?php for ($i = $start; $i <= $end; $i++): ?>
        <?php if ($i === $page): ?>
            <span class="is-current" aria-current="page"><?= $i ?></span>
        <?php else: ?>
            <a href="<?= e(query_url($params, ['page' => $i])) ?>"><?= $i ?></a>
        <?php endif; ?>
    <?php endfor; ?>
    <?php if ($end < $last): ?>
        <?php if ($end < $last - 1): ?><span>…</span><?php endif; ?>
        <a href="<?= e(query_url($params, ['page' => $last])) ?>"><?= $last ?></a>
    <?php endif; ?>
    <?php if ($page < $last): ?>
        <a href="<?= e(query_url($params, ['page' => $page + 1])) ?>" aria-label="Page suivante">›</a>
    <?php endif; ?>
</nav>
<?php endif; ?>
