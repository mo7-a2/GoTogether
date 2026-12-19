<?php
/**
 * GoTogether — P1 status view (temporary; replaced by the real landing page in P2)
 * Path: app/Views/public/status.php
 */
?>
<div class="card">
    <h2>Phase 1 foundation is running</h2>
    <p class="muted">
        This page proves the custom MVC kernel boots: front controller &rarr; router &rarr;
        controller &rarr; model layer &rarr; view &rarr; layout. The public landing page,
        authentication and the role dashboards arrive in P2.
    </p>

    <div class="grid">
        <div class="tile">
            <div class="k">PHP</div>
            <div class="v"><?= e($php) ?></div>
        </div>
        <div class="tile">
            <div class="k">Database (Singleton)</div>
            <div class="v <?= $dbOk ? 'ok' : 'bad' ?>">
                <?= $dbOk ? 'Connected &middot; ' . e($dbDriver) : 'Not connected (see storage/logs/app.log)' ?>
            </div>
        </div>
        <div class="tile">
            <div class="k">Timezone</div>
            <div class="v"><?= e(date_default_timezone_get()) ?></div>
        </div>
        <div class="tile">
            <div class="k">Registered routes</div>
            <div class="v">R1 <code>/</code> &middot; <code>/health</code></div>
        </div>
    </div>

    <h3>What exists after P1</h3>
    <ul class="plain">
        <li>Front controller, autoloader, router with <code>{id}</code> placeholders, request/response, view + layout, session, CSRF scaffold, error handler with logging.</li>
        <li><strong>Database singleton</strong> (<code>app/Core/Database.php</code>) used by every model through <code>Model::query()</code>.</li>
        <li>Complete 14-table schema (<code>database/schema.sql</code>) and an all-status demonstration seed (<code>database/seed.sql</code>).</li>
        <li>Automated checks: <code>tests/run_smoke.php</code> (16 assertions) and <code>tests/http_smoke.php</code> (9 HTTP assertions).</li>
    </ul>
    <p class="muted">
        Data shown in this project is demonstration data. Transport options are fictional
        sample entries and all distance/ETA/payment features are simulated &mdash; never live GPS or real payments.
    </p>
</div>
