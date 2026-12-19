<h1 class="h3 fw-bold mb-4">My profile</h1>
<div class="gt-card" style="max-width:480px">
    <?php if ($photo): ?>
        <img src="<?= e(asset($photo)) ?>" alt="Your profile photo" width="160" height="160" class="rounded-circle mb-3" style="object-fit:cover">
    <?php else: ?>
        <p class="gt-muted">No photo yet.</p>
    <?php endif; ?>
    <p class="fw-semibold"><?= e((string)($authName ?? '')) ?></p>
    <form method="post" action="<?= e(url('/profile/photo')) ?>" enctype="multipart/form-data">
        <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
        <label class="form-label" for="photo">Profile photo (JPG, PNG or WEBP, up to 2 MB)</label>
        <input class="form-control mb-3" type="file" id="photo" name="photo" accept="image/jpeg,image/png,image/webp" required>
        <button class="btn btn-dark">Upload photo</button>
    </form>
</div>
