<h1 class="h3 fw-bold mb-4">All rides</h1>
<div class="gt-card table-responsive"><table class="table mb-0">
    <tr><th>#</th><th>Passenger</th><th>Route</th><th>Status</th><th>Fare</th></tr>
    <?php foreach ($rides as $r): ?>
        <tr><td><?= (int)$r['ride_id'] ?></td><td><?= e($r['full_name']) ?></td>
            <td><?= e($r['pickup_location']) ?> to <?= e($r['destination_location']) ?></td>
            <td><span class="gt-badge gt-badge-<?= e($r['status']) ?>"><?= e($r['status']) ?></span></td>
            <td><?= e(number_format((float)$r['total_fare'], 2)) ?></td></tr>
    <?php endforeach; ?>
</table></div>
