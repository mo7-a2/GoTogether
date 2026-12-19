<?php
/**
 * GoTogether — Auth layout (login / register)
 * Path: app/Views/layouts/auth.php
 */
?>
<!doctype html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($title ?? 'GoTogether') ?></title>
    <link rel="stylesheet" href="<?= e(asset('assets/vendor/bootstrap/bootstrap.min.css')) ?>">
    <link rel="stylesheet" href="<?= e(asset('assets/css/app.css')) ?>">
</head>
<body class="gt-body">
<div class="gt-auth-wrap">
    <aside class="gt-auth-side">
        <a class="gt-brand mb-4" href="<?= e(url('/')) ?>"><span class="gt-logo">GT</span> GoTogether</a>
        <h1>Move around the city, together.</h1>
        <p class="mt-3 mb-0">
            Book a ride, follow your trip, and compare local alternatives — in one place.
            Demonstration project: tracking and payments are simulated.
        </p>
        <p class="mt-4 small" style="color:rgba(255,255,255,.55)">
            SW302 Web Engineering &middot; custom PHP MVC
        </p>
    </aside>

    <section class="gt-auth-panel">
        <div class="gt-card-auth">
            <?php foreach (($flash ?? []) as $type => $message): ?>
                <div class="alert alert-<?= e($type === 'success' ? 'success' : ($type === 'info' ? 'info' : 'danger')) ?> alert-dismissible fade show" role="alert">
                    <?= e($message) ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
                </div>
            <?php endforeach; ?>

            <?= $content /* our own trusted template output */ ?>

            <p class="text-center gt-muted small mt-4 mb-0">
                Demonstration accounts are documented in the README (Phase D).
            </p>
        </div>
    </section>
</div>
<script src="<?= e(asset('assets/vendor/bootstrap/bootstrap.bundle.min.js')) ?>"></script>
</body>
</html>
