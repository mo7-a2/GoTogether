<?php
/**
 * GoTogether — Registration view (R5/R6) — passengers only.
 * Path: app/Views/auth/register.php
 */
$old = $old ?? [];
$errors = $errors ?? [];
?>
<h2 class="h4 fw-bold mb-1">Create your account</h2>
<p class="gt-muted mb-4">Passenger registration. Driver accounts are created by the administrator.</p>

<form method="post" action="<?= e(url('/register')) ?>" novalidate>
    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">

    <div class="mb-3">
        <label for="full_name" class="form-label fw-semibold">Full name</label>
        <input type="text" class="form-control <?= isset($errors['full_name']) ? 'is-invalid' : '' ?>"
               id="full_name" name="full_name" value="<?= e($old['full_name'] ?? '') ?>" required>
        <?php if (isset($errors['full_name'])): ?><div class="invalid-feedback"><?= e($errors['full_name']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="email" class="form-label fw-semibold">Email address</label>
        <input type="email" class="form-control <?= isset($errors['email']) ? 'is-invalid' : '' ?>"
               id="email" name="email" value="<?= e($old['email'] ?? '') ?>" required>
        <?php if (isset($errors['email'])): ?><div class="invalid-feedback"><?= e($errors['email']) ?></div><?php endif; ?>
    </div>

    <div class="mb-3">
        <label for="phone" class="form-label fw-semibold">Phone number</label>
        <input type="tel" class="form-control <?= isset($errors['phone']) ? 'is-invalid' : '' ?>"
               id="phone" name="phone" value="<?= e($old['phone'] ?? '') ?>"
               placeholder="+201000000000" required>
        <?php if (isset($errors['phone'])): ?><div class="invalid-feedback"><?= e($errors['phone']) ?></div><?php endif; ?>
    </div>

    <div class="row">
        <div class="col-sm-6 mb-3">
            <label for="password" class="form-label fw-semibold">Password</label>
            <input type="password" class="form-control <?= isset($errors['password']) ? 'is-invalid' : '' ?>"
                   id="password" name="password" required minlength="8">
            <?php if (isset($errors['password'])): ?><div class="invalid-feedback"><?= e($errors['password']) ?></div><?php endif; ?>
        </div>
        <div class="col-sm-6 mb-3">
            <label for="password_confirmation" class="form-label fw-semibold">Confirm password</label>
            <input type="password" class="form-control" id="password_confirmation"
                   name="password_confirmation" required minlength="8">
        </div>
    </div>
    <p class="gt-muted small">At least 8 characters.</p>

    <button type="submit" class="btn btn-primary w-100 fw-semibold" style="background:var(--gt-navy);border-color:var(--gt-navy)">
        Create account
    </button>
</form>

<p class="text-center mt-4 mb-0 gt-muted">
    Already registered? <a class="gt-link" href="<?= e(url('/login')) ?>">Sign in</a>
</p>
