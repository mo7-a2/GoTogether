<?php $action = $ride ? '/passenger/rides/' . $ride['ride_id'] . '/edit' : '/passenger/book'; ?>
<h1 class="h3 fw-bold mb-4"><?= $ride ? 'Edit ride' : 'Book a ride' ?></h1>
<div class="gt-card" style="max-width:640px">
<form id="ride-form" method="post" action="<?= e(url($action)) ?>" data-estimate="<?= e(url('/api/fare/estimate')) ?>">
    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
    <?php foreach (['from' => ['Pickup', 'pickup_landmark_id'], 'to' => ['Destination', 'destination_landmark_id']] as $name => [$label, $column]): ?>
        <label class="form-label fw-semibold" for="<?= $name ?>"><?= $label ?></label>
        <select class="form-select mb-3" id="<?= $name ?>" name="<?= $name ?>" required>
            <option value="">Choose a place</option>
            <?php foreach ($landmarks as $l): ?>
                <option value="<?= (int)$l['landmark_id'] ?>" <?= ($ride[$column] ?? null) == $l['landmark_id'] ? 'selected' : '' ?>><?= e($l['name']) ?></option>
            <?php endforeach; ?>
        </select>
    <?php endforeach; ?>
    <label class="form-label fw-semibold" for="method">Payment method (simulated)</label>
    <select class="form-select mb-3" id="method" name="method">
        <?php foreach ($methods as $m): ?>
            <option value="<?= (int)$m['method_id'] ?>" <?= ($ride['payment_method_id'] ?? null) == $m['method_id'] ? 'selected' : '' ?>><?= e($m['name']) ?></option>
        <?php endforeach; ?>
    </select>
    <p id="estimate" class="alert alert-light border" aria-live="polite">Choose both places to see the fare.</p>
    <button class="btn btn-dark"><?= $ride ? 'Save changes' : 'Request ride' ?></button>
</form>
</div>
<script src="<?= e(asset('assets/js/rides.js')) ?>"></script>
