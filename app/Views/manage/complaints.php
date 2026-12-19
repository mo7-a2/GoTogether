<h1 class="h3 fw-bold mb-4">Complaints review</h1>
<?php foreach ($items as $i): ?>
    <form class="gt-card mb-3" method="post" action="<?= e(url('/operations/complaints/' . $i['complaint_id'])) ?>">
        <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
        <p class="fw-semibold mb-1"><?= e($i['subject']) ?></p>
        <p class="gt-muted"><?= e($i['full_name']) ?>: <?= e($i['description']) ?></p>
        <div class="d-flex flex-wrap gap-2">
            <select class="form-select w-auto" name="status" aria-label="Status">
                <?php foreach (['open', 'under_review', 'resolved', 'rejected', 'closed'] as $s): ?><option <?= $i['status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
            </select>
            <input class="form-control w-auto flex-grow-1" name="note" maxlength="500" placeholder="Resolution note" value="<?= e($i['resolution_notes'] ?? '') ?>">
            <button class="btn btn-dark">Save</button>
        </div>
    </form>
<?php endforeach; ?>
