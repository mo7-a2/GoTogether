<h1 class="h3 fw-bold mb-4">Rate your trips</h1>
<?php if (!$rides): ?><p class="gt-muted">Nothing to rate. Completed trips appear here.</p><?php endif; ?>
<?php foreach ($rides as $r): ?>
    <form class="gt-card mb-3" method="post" action="<?= e(url('/ratings/' . $r['ride_id'])) ?>">
        <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
        <p class="fw-semibold"><?= e($r['pickup_location']) ?> to <?= e($r['destination_location']) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select w-auto" name="stars" aria-label="Stars"><?php for ($s = 5; $s >= 1; $s--): ?><option value="<?= $s ?>"><?= $s ?> stars</option><?php endfor; ?></select>
            <input class="form-control w-auto flex-grow-1" name="comment" maxlength="500" placeholder="Comment (optional)">
            <button class="btn btn-dark">Send rating</button>
        </div>
    </form>
<?php endforeach; ?>
