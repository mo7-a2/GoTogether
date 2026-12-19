<?php $token = \App\Core\Csrf::token(); $online = $driver['availability'] === 'available'; ?>
<h1 class="h3 fw-bold mb-4">My trips</h1>
<div id="area">
<div class="gt-card mb-3" id="trips" data-count="<?= count($pending) ?>" data-waiting="<?= e(url('/api/driver/waiting')) ?>">
    <p class="mb-2">You are <strong><?= e(str_replace('_', ' ', $driver['availability'])) ?></strong></p>
    <?php if ($driver['availability'] !== 'on_trip'): ?>
        <form id="availability" method="post" action="<?= e(url('/api/driver/availability')) ?>">
            <input type="hidden" name="_token" value="<?= e($token) ?>">
            <input type="hidden" name="availability" value="<?= $online ? 'offline' : 'available' ?>">
            <button class="btn btn-sm btn-dark"><?= $online ? 'Go offline' : 'Go available' ?></button>
        </form>
    <?php endif; ?>
</div>
<?php if ($current): ?>
    <div class="gt-card mb-3">
        <p class="fw-semibold"><?= e($current['pickup_location']) ?> to <?= e($current['destination_location']) ?></p>
        <p><span class="gt-badge gt-badge-<?= e($current['status']) ?>"><?= e($current['status']) ?></span></p>
        <form method="post" action="<?= e(url('/driver/trips/advance')) ?>">
            <input type="hidden" name="_token" value="<?= e($token) ?>">
            <button class="btn btn-dark">Mark as <?= e(str_replace('_', ' ', \App\Models\Trip::NEXT[$current['status']])) ?></button>
        </form>
    </div>
<?php elseif ($online): ?>
    <div class="gt-card">
        <?php if (!$pending): ?><p class="gt-muted mb-0">No rides are waiting.</p><?php endif; ?>
        <?php foreach ($pending as $p): ?>
            <form class="d-flex justify-content-between align-items-center border-bottom py-3" method="post"
                  action="<?= e(url('/driver/trips/' . $p['ride_id'] . '/accept')) ?>">
                <input type="hidden" name="_token" value="<?= e($token) ?>">
                <span><?= e($p['pickup_location']) ?> to <?= e($p['destination_location']) ?>, <?= e(number_format((float)$p['total_fare'], 2)) ?> <?= e($p['currency']) ?></span>
                <button class="btn btn-sm btn-dark">Accept</button>
            </form>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
</div>
<script src="<?= e(asset('assets/js/driver.js')) ?>"></script>
