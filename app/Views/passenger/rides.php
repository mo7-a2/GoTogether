<div class="d-flex justify-content-between align-items-center mb-4">
    <h1 class="h3 fw-bold mb-0">My rides</h1>
    <a class="btn btn-dark" href="<?= e(url('/passenger/book')) ?>">Book a ride</a>
</div>
<div class="gt-card table-responsive">
<?php if (!$rides): ?>
    <p class="gt-muted mb-0">No rides yet. Book your first one.</p>
<?php else: ?>
    <table class="table align-middle mb-0">
        <tr><th>Route</th><th>Status</th><th>Fare</th><th></th></tr>
        <?php foreach ($rides as $r): ?>
            <tr>
                <td><?= e($r['pickup_location']) ?> to <?= e($r['destination_location']) ?></td>
                <td><span class="gt-badge gt-badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
                <td><?= e(number_format((float)$r['total_fare'], 2)) ?> <?= e($r['currency']) ?></td>
                <td><a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/passenger/rides/' . $r['ride_id'])) ?>">Open</a></td>
            </tr>
        <?php endforeach; ?>
    </table>
<?php endif; ?>
</div>
