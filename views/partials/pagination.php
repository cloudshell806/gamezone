<?php
/**
 * GAMEZONE - Pagination partial.
 * Expected: $result (array with page/pages), $query (array of query params),
 *           $basePath (string, e.g. '/games').
 */
$result  = $result ?? ['page' => 1, 'pages' => 1];
$query   = $query ?? [];
$basePath = $basePath ?? ($_GET['route'] ?? '/games');

if (($result['pages'] ?? 1) <= 1) {
    return;
}

$mk = function (int $page) use ($query, $basePath): string {
    $q = $query;
    if ($page > 1) {
        $q['page'] = $page;
    } else {
        unset($q['page']);
    }
    $qs = http_build_query($q);
    return url($basePath) . ($qs !== '' ? '?' . $qs : '');
};

$page   = (int) $result['page'];
$pages  = (int) $result['pages'];
$window = [];
$start  = max(1, $page - 2);
$end    = min($pages, $page + 2);
for ($i = $start; $i <= $end; $i++) {
    $window[] = $i;
}
?>
<nav class="pagination" aria-label="Pagination">
  <?php if ($page > 1): ?>
    <a class="page-btn" href="<?= e($mk($page - 1)) ?>" rel="prev"><i class="bi bi-chevron-left"></i></a>
  <?php endif; ?>

  <?php if ($start > 1): ?>
    <a class="page-btn" href="<?= e($mk(1)) ?>">1</a>
    <?php if ($start > 2): ?><span class="page-ellipsis">…</span><?php endif; ?>
  <?php endif; ?>

  <?php foreach ($window as $i): ?>
    <?php if ($i === $page): ?>
      <span class="page-btn current" aria-current="page"><?= $i ?></span>
    <?php else: ?>
      <a class="page-btn" href="<?= e($mk($i)) ?>"><?= $i ?></a>
    <?php endif; ?>
  <?php endforeach; ?>

  <?php if ($end < $pages): ?>
    <?php if ($end < $pages - 1): ?><span class="page-ellipsis">…</span><?php endif; ?>
    <a class="page-btn" href="<?= e($mk($pages)) ?>"><?= $pages ?></a>
  <?php endif; ?>

  <?php if ($page < $pages): ?>
    <a class="page-btn" href="<?= e($mk($page + 1)) ?>" rel="next"><i class="bi bi-chevron-right"></i></a>
  <?php endif; ?>
</nav>
