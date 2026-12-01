<label for="shop_name">Nama lapak</label>
<input id="shop_name" name="shop_name" required maxlength="100" value="<?= esc($values['shop_name'] ?? '', 'attr') ?>">
<label for="description">Deskripsi <span class="hint">(opsional)</span></label>
<textarea id="description" name="description" rows="3" maxlength="1000"><?= esc($values['description'] ?? '') ?></textarea>
