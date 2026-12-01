<?= csrf_field() ?>
<input type="hidden" name="checkout_key" value="<?= esc($key, 'attr') ?>">
<input type="hidden" name="fingerprint" value="<?= esc($fingerprint, 'attr') ?>">
<input type="hidden" name="method" value="<?= esc($method, 'attr') ?>">
