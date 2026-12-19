<?php /** Path: app/Views/errors/403.php — rendered by RoleMiddleware on unauthorized access */ ?>
<div class="gt-card text-center py-5">
    <h1 class="h3 fw-bold mb-2">403 — Access denied</h1>
    <p class="gt-muted mb-4">
        Your account role does not have permission to open this page.
        This check is enforced on the server, not only hidden in the interface.
    </p>
    <p class="mb-0">
        <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/')) ?>">Home</a>
        <?php if (!empty($authRole)): ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url(match ($authRole) {
                'passenger' => '/passenger/dashboard', 'driver' => '/driver/dashboard',
                'operations' => '/operations/dashboard', 'admin' => '/admin/dashboard', default => '/'
            })) ?>">Go to my dashboard</a>
        <?php else: ?>
            <a class="btn btn-primary btn-sm" href="<?= e(url('/login')) ?>">Sign in</a>
        <?php endif; ?>
    </p>
</div>
