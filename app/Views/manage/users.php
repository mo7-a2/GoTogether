<h1 class="h3 fw-bold mb-4">Users and roles</h1>
<div class="gt-card">
<?php foreach ($users as $u): ?>
    <form class="d-flex flex-wrap gap-2 align-items-center border-bottom py-2" method="post" action="<?= e(url('/admin/users/' . $u['user_id'])) ?>">
        <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
        <span class="me-auto"><?= e($u['full_name']) ?> <span class="gt-muted small"><?= e($u['email']) ?></span></span>
        <?php if ((int)$u['user_id'] === $me): ?><span class="gt-muted">You (<?= e($u['role']) ?>)</span></form><?php continue; endif; ?>
        <?php if ($u['role'] === 'driver'): ?><span>driver</span>
        <?php else: ?>
            <select class="form-select form-select-sm w-auto" name="role" aria-label="Role">
                <?php foreach (['passenger', 'operations', 'admin'] as $role): ?><option <?= $u['role'] === $role ? 'selected' : '' ?>><?= $role ?></option><?php endforeach; ?>
            </select>
        <?php endif; ?>
        <select class="form-select form-select-sm w-auto" name="status" aria-label="Status">
            <?php foreach (['active', 'suspended'] as $s): ?><option <?= $u['account_status'] === $s ? 'selected' : '' ?>><?= $s ?></option><?php endforeach; ?>
        </select>
        <button class="btn btn-sm btn-dark">Save</button>
    </form>
<?php endforeach; ?>
</div>
