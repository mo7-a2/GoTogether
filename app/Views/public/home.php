<?php
/**
 * GoTogether — Public landing page (R1)
 * Path: app/Views/public/home.php
 * City name comes from settings (BADR CITY in the seed) — never hardcoded.
 */
?>
<section class="gt-hero mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <h1 class="display-6 fw-bold mb-3">Ride booking &amp; local mobility in <?= e($city) ?></h1>
            <p class="lead mb-4">
                Book a ride, follow your trip from request to completion, pay with a
                configured method, and compare local transport alternatives — all in one platform.
            </p>
            <div class="d-flex flex-wrap gap-2">
                <a class="btn btn-light fw-semibold" href="<?= e(url('/register')) ?>">Get started</a>
                <a class="btn btn-outline-light" href="<?= e(url('/login')) ?>">Sign in</a>
            </div>
        </div>
        <div class="col-lg-5">
            <div class="bg-white rounded-4 p-4" style="color:var(--gt-ink)">
                <h2 class="h6 text-uppercase gt-muted mb-3" style="letter-spacing:.08em">Registration is open</h2>
                <div class="d-flex align-items-end gap-2 mb-2">
                    <span class="display-6 fw-bold" style="color:var(--gt-navy)"><?= e((string)$counts['passenger']) ?></span>
                    <span class="gt-muted mb-2">demo passengers registered</span>
                </div>
                <hr>
                <p class="mb-1 small"><strong><?= e($region) ?></strong> &middot; demonstration region</p>
                <p class="gt-muted small mb-0">
                    All accounts, locations and trips on this platform are fictional demonstration data.
                </p>
            </div>
        </div>
    </div>
</section>

<div class="row g-3 mb-4">
    <div class="col-md-4">
        <div class="gt-card h-100">
            <h3 class="h6 fw-bold">Book in seconds</h3>
            <p class="gt-muted small mb-0">
                Enter pickup and destination, choose a configured payment method and see an
                estimated fare before you confirm. Fares are estimates, clearly labelled.
            </p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gt-card h-100">
            <h3 class="h6 fw-bold">Simulated tracking</h3>
            <p class="gt-muted small mb-0">
                Follow your ride through its status timeline — request, acceptance, arrival,
                trip and completion. Simulation only: no live GPS.
            </p>
        </div>
    </div>
    <div class="col-md-4">
        <div class="gt-card h-100">
            <h3 class="h6 fw-bold">Local alternatives</h3>
            <p class="gt-muted small mb-0">
                Compare sample bus, microbus and shuttle options for the same route
                when a driver is not available.
            </p>
        </div>
    </div>
</div>

<div class="gt-demo-note mb-4">
    <strong>Demonstration platform.</strong> Payments are simulated (no card details are ever
    requested), tracking is status-based rather than GPS-based, and all names, vehicles and
    transport providers are fictional sample data.
</div>

<div class="gt-card">
    <h2 class="h5 fw-bold mb-3">Who uses GoTogether?</h2>
    <div class="row g-3">
        <div class="col-sm-6 col-lg-3">
            <p class="fw-semibold mb-1">Passengers</p>
            <p class="gt-muted small mb-0">Book rides, follow trips, pay by a configured method, rate drivers and file complaints.</p>
        </div>
        <div class="col-sm-6 col-lg-3">
            <p class="fw-semibold mb-1">Drivers</p>
            <p class="gt-muted small mb-0">Manage availability, accept requests, advance trip status and manage their vehicle.</p>
        </div>
        <div class="col-sm-6 col-lg-3">
            <p class="fw-semibold mb-1">Operations</p>
            <p class="gt-muted small mb-0">Monitor rides and review complaints while they are live.</p>
        </div>
        <div class="col-sm-6 col-lg-3">
            <p class="fw-semibold mb-1">Administrators</p>
            <p class="gt-muted small mb-0">Manage users, drivers, vehicles, fares, alternatives and platform settings.</p>
        </div>
    </div>
</div>
