<h1 class="h3 fw-bold mb-4">Fare settings</h1>
<form class="gt-card" style="max-width:480px" method="post" action="<?= e(url('/admin/fare-settings')) ?>">
    <input type="hidden" name="_token" value="<?= e(\App\Core\Csrf::token()) ?>">
    <?php foreach (\App\Models\Backoffice::FARE as $field): ?>
        <label class="form-label" for="<?= $field ?>"><?= e(ucfirst(str_replace('_', ' ', $field))) ?></label>
        <input class="form-control mb-3" type="number" step="0.01" min="0" max="1000" required id="<?= $field ?>" name="<?= $field ?>" value="<?= e((string)($fare[$field] ?? '')) ?>">
    <?php endforeach; ?>
    <button class="btn btn-dark">Save prices</button>
</form>
