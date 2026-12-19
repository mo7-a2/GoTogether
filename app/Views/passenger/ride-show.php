<?php $base = '/passenger/rides/' . $ride['ride_id']; ?>
<h1 class="h3 fw-bold mb-3">Ride #<?= (int)$ride['ride_id'] ?></h1>
<div class="gt-card mb-3" style="max-width:640px" id="ride" data-status="<?= e($ride['status']) ?>"
     data-url="<?= e(url('/api/passenger/rides/' . $ride['ride_id'] . '/status')) ?>">
    <p><span class="gt-badge gt-badge-<?= e($ride['status']) ?>"><?= e($ride['status']) ?></span></p>
    <p class="fw-semibold"><?= e($ride['pickup_location']) ?> to <?= e($ride['destination_location']) ?></p>
    <p class="gt-muted">About <?= e($ride['estimated_distance_km']) ?> km, <?= e($ride['estimated_duration_min']) ?> min</p>
    <?php if (in_array($ride['status'], ['accepted', 'driver_arriving'], true)): ?>
        <p>Estimated arrival: about <?= $ride['status'] === 'accepted' ? 8 : 4 ?> min (simulated)</p>
    <?php endif; ?>
    <p class="h5"><?= e(number_format((float)$ride['total_fare'], 2)) ?> <?= e($ride['currency']) ?></p>
    <?php if ($ride['driver_name']): ?>
        <p>Driver: <strong><?= e($ride['driver_name']) ?></strong>, <?= e($ride['color'] . ' ' . $ride['make'] . ' ' . $ride['model']) ?> (<?= e($ride['plate_number']) ?>)</p>
    <?php endif; ?>
    <p class="gt-muted small mb-0">Simulated payment: <?= e($ride['payment_status']) ?></p>
    <?php if ($ride['status'] === 'pending'): ?>
        <a class="btn btn-sm btn-outline-secondary mt-3" href="<?= e(url($base . '/edit')) ?>">Edit ride</a>
    <?php endif; ?>
</div>
<?php if (in_array($ride['status'], \App\Models\Booking::CANCELLABLE, true)): ?>
<form class="gt-card" style="max-width:640px" method="post" action="<?= e(url($base . '/cancel')) ?>">
    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
    <label class="form-label fw-semibold" for="reason">Why are you cancelling?</label>
    <input class="form-control mb-3" id="reason" name="reason" minlength="5" maxlength="255" required>
    <button class="btn btn-outline-danger btn-sm">Cancel ride</button>
</form>
<?php endif; ?>
<script src="<?= e(asset('assets/js/rides.js')) ?>"></script>
