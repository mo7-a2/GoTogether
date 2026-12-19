<h1 class="h3 fw-bold mb-4">Other ways to travel</h1>
<form class="d-flex gap-2 mb-3" method="get" action="<?= e(url('/alternative-transport')) ?>">
    <input class="form-control" name="q" value="<?= e($q) ?>" placeholder="Search a place or provider" aria-label="Search">
    <button class="btn btn-dark">Search</button>
</form>
<?php if (!$items): ?><p class="gt-muted">No routes match your search.</p><?php endif; ?>
<?php foreach ($items as $i): ?>
    <div class="gt-card mb-2">
        <p class="fw-semibold mb-1"><?= e($i['provider_name']) ?> (<?= e(str_replace('_', ' ', $i['type'])) ?>)</p>
        <p class="mb-0"><?= e($i['start_location']) ?> to <?= e($i['end_location']) ?>: <?= (int)$i['estimated_duration_min'] ?> min, <?= e($i['estimated_cost'] . ' ' . $i['currency']) ?></p>
    </div>
<?php endforeach; ?>
