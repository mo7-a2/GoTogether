<?php /** Path: app/Views/errors/500.php — generic; never contains exception details */ ?>
<div class="gt-card text-center py-5">
    <h1 class="h3 fw-bold mb-2">500 — Server error</h1>
    <p class="gt-muted mb-4">
        An unexpected error occurred. The technical details were written to
        <code>storage/logs/app.log</code> and are not shown to users.
    </p>
    <a class="btn btn-outline-secondary btn-sm" href="<?= e(url('/')) ?>">&larr; Back to the home page</a>
</div>
