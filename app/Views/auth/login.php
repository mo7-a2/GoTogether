<?php
/**
 * GoTogether — Login view (R3/R4)
 * Path: app/Views/auth/login.php
 * $old / $errors provided by AuthController (one-shot from session).
 */
$old = $old ?? [];
$errors = $errors ?? [];
?>
<h2 class="h4 fw-bold mb-1">Welcome back</h2>
<p class="gt-muted mb-4">Sign in to continue to your dashboard.</p>

<form method="post" action="<?= e(url('/login')) ?>" novalidate>
    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">

    <div class="mb-3">
        <label for="email" class="form-label fw-semibold">Email address</label>
        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required autofocus>
        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>

    <div class="mb-4">
        <label for="password" class="form-label fw-semibold">Password</label>
        <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
               id="password" name="password" required>
        <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
    </div>

    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background:var(--gt-navy);border-color:var(--gt-navy)">
        Sign in
    </button>
</form>

<p class="text-center mt-4 mb-0 gt-muted">
    New here? <a class="gt-link" href="<?= e(url('/register')) ?>">Create an account</a>
</p>
