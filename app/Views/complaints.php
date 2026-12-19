<?php $token = \App\Core\Csrf::token(); ?>
<h1 class="h3 fw-bold mb-4">My complaints</h1>
<form class="gt-card mb-4" method="post" action="<?= e(url($edit ? '/complaints/' . $edit['complaint_id'] . '/edit' : '/complaints')) ?>">
    <input type="hidden" name="_token" value="<?= e($token) ?>">
    <label class="form-label fw-semibold" for="category">Type</label>
    <select class="form-select mb-3" id="category" name="category">
        <?php foreach (\App\Controllers\ComplaintController::CATEGORIES as $c): ?>
            <option <?= ($edit['category'] ?? '') === $c ? 'selected' : '' ?>><?= e($c) ?></option>
        <?php endforeach; ?>
    </select>
    <label class="form-label fw-semibold" for="subject">Subject</label>
    <input class="form-control mb-3" id="subject" name="subject" minlength="3" maxlength="150" required value="<?= e($edit['subject'] ?? '') ?>">
    <label class="form-label fw-semibold" for="description">What happened?</label>
    <textarea class="form-control mb-3" id="description" name="description" rows="4" minlength="10" maxlength="2000" required><?= e($edit['description'] ?? '') ?></textarea>
    <button class="btn btn-dark"><?= $edit ? 'Save changes' : 'Send complaint' ?></button>
</form>
<div class="gt-card">
    <?php if (!$items): ?><p class="gt-muted mb-0">No complaints yet.</p><?php endif; ?>
    <?php foreach ($items as $i): ?>
        <div class="border-bottom py-3">
            <p class="fw-semibold mb-1"><?= e($i['subject']) ?> <span class="badge text-bg-light"><?= e($i['status']) ?></span></p>
            <p class="gt-muted mb-2"><?= e($i['category']) ?>: <?= e($i['description']) ?></p>
            <?php if ($i['status'] === 'open'): ?>
                <a class="btn btn-sm btn-outline-secondary" href="<?= e(url('/complaints/' . $i['complaint_id'] . '/edit')) ?>">Edit</a>
                <form class="d-inline" data-delete method="post" action="<?= e(url('/complaints/' . $i['complaint_id'] . '/delete')) ?>" >
                    <input type="hidden" name="_token" value="<?= e($token) ?>">
                    <button class="btn btn-sm btn-outline-danger">Delete</button>
                </form>
            <?php endif; ?>
        </div>
    <?php endforeach; ?>
</div>

<script src="<?= e(asset('assets/js/rides.js')) ?>"></script>
