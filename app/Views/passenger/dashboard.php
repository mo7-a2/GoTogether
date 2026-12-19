<?php
/**
 * GoTogether — Passenger dashboard (R8)
 * Path: app/Views/passenger/dashboard.php
 * Data: $counts (total/active/completed/cancelled), $activeRide (or null).
 */
$statusLabels = [
    'pending' => 'Waiting for a driver', 'accepted' => 'Driver accepted',
    'driver_arriving' => 'Driver arriving', 'in_progress' => 'In progress',
    'completed' => 'Completed', 'cancelled' => 'Cancelled',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Your dashboard</h1>
        <p class="gt-muted mb-0">Book rides and follow them from request to completion.</p>
    </div>
    <a class="btn btn-primary fw-semibold" style="background:var(--gt-teal);border-color:var(--gt-teal)"
       href="<?= e(url('/passenger/book')) ?>">Book a ride</a>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Total rides</div>
            <div class="gt-stat-value"><?= e((string)$counts['total']) ?></div>
            <div class="gt-stat-foot">all time</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Active</div>
            <div class="gt-stat-value"><?= e((string)$counts['active']) ?></div>
            <div class="gt-stat-foot">pending / in progress</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Completed</div>
            <div class="gt-stat-value"><?= e((string)$counts['completed']) ?></div>
            <div class="gt-stat-foot">rate your drivers</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Cancelled</div>
            <div class="gt-stat-value"><?= e((string)$counts['cancelled']) ?></div>
            <div class="gt-stat-foot">history kept</div></div>
    </div>
</div>

<div class="gt-card mb-4">
    <h2 class="h5 fw-bold mb-3">Current ride</h2>
    <?php if ($activeRide === null): ?>
        <p class="gt-muted mb-2">You have no active ride right now.</p>
        <p class="mb-0">
            <a class="gt-link" href="<?= e(url('/passenger/book')) ?>">Request a ride</a>.
        </p>
    <?php else: ?>
        <div class="d-flex flex-wrap align-items-center gap-2 mb-2">
            <span class="gt-badge gt-badge-<?= e($activeRide['status']) ?>">
                <?= e($statusLabels[$activeRide['status']] ?? $activeRide['status']) ?>
            </span>
            <span class="gt-muted small">requested <?= e($activeRide['requested_at']) ?></span>
        </div>
        <p class="mb-1"><strong><?= e($activeRide['pickup_location']) ?></strong>
            <span class="gt-muted">&rarr;</span>
            <strong><?= e($activeRide['destination_location']) ?></strong></p>
        <p class="gt-muted small mb-0">
            Estimated fare <?= e(number_format((float)$activeRide['total_fare'], 2)) ?> <?= e($activeRide['currency']) ?>
            &middot; <?= e((string)$activeRide['estimated_distance_km']) ?> km estimate
            &middot; <a class="gt-link" href="<?= e(url('/passenger/rides/' . $activeRide['ride_id'])) ?>">Open trip</a>
        </p>
    <?php endif; ?>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="gt-card h-100">
            <h2 class="h5 fw-bold mb-3">How booking works</h2>
            <ol class="gt-muted mb-0" style="line-height:1.9">
                <li>Enter pickup and destination, pick a payment method.</li>
                <li>See the estimated fare (estimate — not a fixed price).</li>
                <li>A driver accepts; ride &amp; vehicle details appear.</li>
                <li>Follow status to completion, then rate the trip.</li>
            </ol>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="gt-card h-100">
            <h2 class="h5 fw-bold mb-3">Need help?</h2>
            <p class="gt-muted small">Something went wrong on a trip? File a complaint and operations will review it.</p>
            <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/complaints')) ?>">Open complaints</a>
        </div>
    </div>
</div>
