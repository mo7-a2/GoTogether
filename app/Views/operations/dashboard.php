<?php
/**
 * GoTogether — Operations dashboard (R24)
 * Path: app/Views/operations/dashboard.php
 * Data: $stats (counts by status), $openComplaints, $availableDrivers.
 */
$labels = [
    'pending' => 'Pending', 'accepted' => 'Accepted', 'driver_arriving' => 'Driver arriving',
    'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
];
$active = $stats['pending'] + $stats['accepted'] + $stats['driver_arriving'] + $stats['in_progress'];
?>
<h1 class="h3 fw-bold mb-1">Operations dashboard</h1>
<p class="gt-muted mb-4">Live view of platform activity.</p>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Active rides</div>
            <div class="gt-stat-value"><?= e((string)$active) ?></div>
            <div class="gt-stat-foot">pending + in progress</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Open complaints</div>
            <div class="gt-stat-value"><?= e((string)$openComplaints) ?></div>
            <div class="gt-stat-foot">awaiting review</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Available drivers</div>
            <div class="gt-stat-value"><?= e((string)$availableDrivers) ?></div>
            <div class="gt-stat-foot">approved &amp; available</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Completed rides</div>
            <div class="gt-stat-value"><?= e((string)$stats['completed']) ?></div>
            <div class="gt-stat-foot">all time</div></div>
    </div>
</div>

<div class="gt-card mb-4">
    <h2 class="h5 fw-bold mb-3">Rides by status</h2>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead><tr><th>Status</th><th class="text-end">Count</th></tr></thead>
            <tbody>
            <?php foreach ($labels as $key => $label): ?>
                <tr>
                    <td><span class="gt-badge gt-badge-<?= e($key) ?>"><?= e($label) ?></span></td>
                    <td class="text-end fw-semibold"><?= e((string)$stats[$key]) ?></td>
                </tr>
            <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<div class="gt-card">
    <h2 class="h5 fw-bold mb-2">Monitoring tools</h2>
    <p class="gt-muted small mb-3">
        Open Rides or Complaints from the menu to review them.
        </p>
    <p class="gt-muted small mb-0">
        Operations can monitor and review; ride cancellation authority belongs to the
        administrator (R27), and no cancellation route is exposed here by design.
    </p>
</div>
