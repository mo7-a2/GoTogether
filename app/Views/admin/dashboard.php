<?php
/**
 * GoTogether — Administrator dashboard (R30)
 * Path: app/Views/admin/dashboard.php
 * Data: $roles, $rideStats, $revenue (string), $currency, $openComplaints,
 *       $pendingDrivers, $city.
 * All revenue figures are SIMULATED — labelled everywhere.
 */
$labels = [
    'pending' => 'Pending', 'accepted' => 'Accepted', 'driver_arriving' => 'Driver arriving',
    'in_progress' => 'In progress', 'completed' => 'Completed', 'cancelled' => 'Cancelled',
];
?>
<div class="d-flex flex-wrap justify-content-between align-items-center mb-4 gap-2">
    <div>
        <h1 class="h3 fw-bold mb-1">Administration</h1>
        <p class="gt-muted mb-0">Platform overview for <strong><?= e($city) ?></strong>.</p>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Passengers</div>
            <div class="gt-stat-value"><?= e((string)$roles['passenger']) ?></div>
            <div class="gt-stat-foot"><?= e((string)$roles['driver']) ?> drivers &middot;
                <?= e((string)($roles['operations'] + $roles['admin'])) ?> staff</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Pending driver approvals</div>
            <div class="gt-stat-value"><?= e((string)$pendingDrivers) ?></div>
            <div class="gt-stat-foot">awaiting approval</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Open complaints</div>
            <div class="gt-stat-value"><?= e((string)$openComplaints) ?></div>
            <div class="gt-stat-foot">awaiting action</div></div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="gt-stat"><div class="gt-stat-label">Simulated revenue</div>
            <div class="gt-stat-value"><?= e($revenue) ?> <span class="fs-6 gt-muted"><?= e($currency) ?></span></div>
            <div class="gt-stat-foot">SIMULATED payments only</div></div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="gt-card h-100">
            <h2 class="h5 fw-bold mb-3">Rides by status</h2>
            <table class="table table-sm align-middle mb-0">
                <tbody>
                <?php foreach ($labels as $key => $label): ?>
                    <tr>
                        <td><span class="gt-badge gt-badge-<?= e($key) ?>"><?= e($label) ?></span></td>
                        <td class="text-end fw-semibold"><?= e((string)$rideStats[$key]) ?></td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="gt-card h-100">
            <h2 class="h5 fw-bold mb-3">Management modules</h2>
            <ul class="gt-muted mb-0" style="line-height:2">
                <li><a href="<?= e(url('/admin/users')) ?>">Users and roles</a></li>
                <li><a href="<?= e(url('/admin/fare-settings')) ?>">Fare settings</a></li>
                <li><a href="<?= e(url('/operations/rides')) ?>">All rides</a></li>
                <li><a href="<?= e(url('/operations/complaints')) ?>">Complaints review</a></li>
            </ul>
        </div>
    </div>
</div>

<div class="gt-demo-note mt-4">
    <strong>Demonstration notice:</strong> all monetary figures are simulated payment records.
    No real transactions, card data or payouts exist anywhere in this system.
</div>
