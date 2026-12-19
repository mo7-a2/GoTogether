<?php
/**
 * GoTogether — Driver dashboard (R16)
 * Path: app/Views/driver/dashboard.php
 * Data: $driver (or null), $queueSize, $counts.
 * P2: read-only overview. Availability toggle (A6) and queue (A5) arrive in P4.
 */
$driver = $driver ?? null;
$statusTone = ['approved' => 'success', 'pending' => 'warning', 'suspended' => 'danger'];
?>
<h1 class="h3 fw-bold mb-1">Driver dashboard</h1>
<p class="gt-muted mb-4">Your availability, queue and trip summary.</p>

<?php if ($driver === null): ?>
    <div class="alert alert-warning">
        No driver profile is linked to this account. Ask the administrator to complete your driver setup.
    </div>
<?php else: ?>
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="gt-stat"><div class="gt-stat-label">Approval</div>
                <div class="gt-stat-value text-<?= e($statusTone[$driver['approval_status']] ?? 'secondary') ?>">
                    <?= e(ucfirst($driver['approval_status'])) ?></div>
                <div class="gt-stat-foot">set by administrator</div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gt-stat"><div class="gt-stat-label">Availability</div>
                <div class="gt-stat-value"><?= e(str_replace('_', ' ', ucfirst($driver['availability']))) ?></div>
                <div class="gt-stat-foot">change it in My trips</div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gt-stat"><div class="gt-stat-label">Queue</div>
                <div class="gt-stat-value"><?= e((string)$queueSize) ?></div>
                <div class="gt-stat-foot">pending rides visible to you</div></div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="gt-stat"><div class="gt-stat-label">Rating</div>
                <div class="gt-stat-value"><?= e(number_format((float)$driver['rating_avg'], 2)) ?></div>
                <div class="gt-stat-foot"><?= e((string)$driver['rating_count']) ?> ratings</div></div>
        </div>
    </div>

    <div class="row g-3">
        <div class="col-lg-7">
            <div class="gt-card h-100">
                <h2 class="h5 fw-bold mb-3">Trip summary</h2>
                <div class="d-flex gap-4">
                    <div><div class="gt-muted small">Completed trips</div>
                        <div class="h4 mb-0"><?= e((string)$counts['completed']) ?></div></div>
                    <div><div class="gt-muted small">Active trips</div>
                        <div class="h4 mb-0"><?= e((string)$counts['active']) ?></div></div>
                </div>
                <p class="gt-muted small mt-3 mb-0">
                    Accept rides and update their status from My trips.
                </p>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="gt-card h-100">
                <h2 class="h5 fw-bold mb-3">Account</h2>
                <p class="mb-1 small"><span class="gt-muted">Licence:</span>
                    <?= e($driver['license_number']) ?></p>
                <p class="mb-3 small"><span class="gt-muted">Photo:</span>
                    <?= $driver['photo_path'] !== null ? 'uploaded' : 'see My profile' ?></p>
                <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/profile')) ?>">My profile</a>
            </div>
        </div>
    </div>
<?php endif; ?>
