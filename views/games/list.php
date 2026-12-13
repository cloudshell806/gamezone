<?php
/**
 * GAMEZONE - Game listing view (also used by /category and /search)
 * Expected: $result, $heading, $platform, $category, $q, $sort, $categories, $query
 */
$heading  = $heading ?? 'All Games';
$platform = $platform ?? '';
$category = $category ?? '';
$q        = $q ?? '';
$sort     = $sort ?? 'latest';
$query    = $query ?? [];
$catObj   = $categoryObj ?? null;

$mkUrl = function (array $overrides) use ($query, $platform, $category, $q, $sort): string {
    $params = array_merge(
        array_filter(['platform' => $platform, 'category' => $category, 'q' => $q, 'sort' => $sort !== 'latest' ? $sort : '']),
        $overrides
    );
    $params = array_filter($params, fn($v) => $v !== '' && $v !== null);
    if (isset($params['sort']) && $params['sort'] === 'latest') {
        unset($params['sort']);
    }
    if (isset($params['page']) && (int) $params['page'] === 1) {
        unset($params['page']);
    }
    $path = !empty($params['category']) && isset($overrides['category'])
        ? '/category/' . $overrides['category']
        : '/games';
    if (isset($overrides['category'])) {
        unset($params['category']);
    }
    $qs = http_build_query($params);
    return url($path) . ($qs ? '?' . $qs : '');
};
?>

<div class="page-head">
  <div class="container">
    <?= breadcrumbs([
        ['label' => 'Home', 'url' => '/'],
        ['label' => 'Games', 'url' => '/games'],
        ...($catObj ? [['label' => $catObj['name']]] : [($q !== '' ? ['label' => 'Search'] : ['label' => 'Catalog'])]),
    ]) ?>
    <h1 class="page-title"><?= e($heading) ?></h1>
    <?php if (!empty($catObj['description'])): ?>
      <p class="page-sub"><?= e($catObj['description']) ?></p>
    <?php elseif ($q !== ''): ?>
      <p class="page-sub"><?= (int) $result['total'] ?> result(s) for “<?= e($q) ?>”</p>
    <?php else: ?>
      <p class="page-sub"><?= (int) $result['total'] ?> legally free games · official download sources only</p>
    <?php endif; ?>
  </div>
</div>

<section class="section">
  <div class="container">

    <!-- Filters -->
    <div class="filter-bar glass">
      <div class="filter-group" role="group" aria-label="Platform filter">
        <a class="pill <?= $platform === '' ? 'active' : '' ?>" href="<?= e($mkUrl(['platform' => ''])) ?>">All</a>
        <a class="pill <?= $platform === 'pc' ? 'active' : '' ?>" href="<?= e($mkUrl(['platform' => 'pc'])) ?>">
          <i class="bi bi-pc-display"></i> PC</a>
        <a class="pill <?= $platform === 'android' ? 'active' : '' ?>" href="<?= e($mkUrl(['platform' => 'android'])) ?>">
          <i class="bi bi-google-play"></i> Android</a>
        <a class="pill <?= $platform === 'browser' ? 'active' : '' ?>" href="<?= e($mkUrl(['platform' => 'browser'])) ?>">
          <i class="bi bi-globe2"></i> Browser</a>
      </div>

      <form class="filter-search" action="<?= e(url('/search')) ?>" method="get">
        <i class="bi bi-search"></i>
        <input type="search" name="q" value="<?= e($q) ?>" placeholder="Search..." aria-label="Search games">
      </form>

      <label class="filter-sort">
        <span class="muted small">Sort</span>
        <select id="sortSelect" aria-label="Sort games">
          <?php
          $sorts = [
              'latest'   => 'Newest',
              'downloads'=> 'Most downloaded',
              'rating'   => 'Top rated',
              'views'    => 'Most viewed',
              'release'  => 'Release date',
              'title'    => 'A-Z',
          ];
          foreach ($sorts as $val => $label): ?>
            <option value="<?= e($val) ?>" <?= $sort === $val ? 'selected' : '' ?>><?= e($label) ?></option>
          <?php endforeach; ?>
        </select>
      </label>
    </div>

    <?php if ($category === '' && $q === '' && !empty($categories) && empty($isSearch)): ?>
      <!-- Category chips row on the main catalog -->
      <div class="chip-row">
        <?php foreach ($categories as $c): ?>
          <a class="chip <?= $c['slug'] === $category ? 'active' : '' ?>"
             href="<?= e(url('/category/' . $c['slug'])) ?>"
             style="--cat: <?= e($c['color'] ?: '#39ff14') ?>">
            <i class="bi <?= e($c['icon'] ?: 'bi-joystick') ?>"></i> <?= e($c['name']) ?>
          </a>
        <?php endforeach; ?>
      </div>
    <?php endif; ?>

    <?php if (!$result['items']): ?>
      <div class="empty-state glass">
        <i class="bi bi-emoji-frown"></i>
        <h3>No games found</h3>
        <p class="muted">Try a different search or clear the filters.</p>
        <a class="btn btn-primary" href="<?= e(url('/games')) ?>">Browse all games</a>
      </div>
    <?php else: ?>
      <div class="grid cards-grid">
        <?php foreach ($result['items'] as $g): $game = $g; require __DIR__ . '/../partials/game-card.php'; endforeach; ?>
      </div>

      <?php
      $basePath = $category !== '' ? '/category/' . $category : '/games';
      require __DIR__ . '/../partials/pagination.php';
      ?>
    <?php endif; ?>

  </div>
</section>
