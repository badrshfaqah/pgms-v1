<?php
/** @var string $name @var array $f @var mixed $value @var ?int $pid */
$type = $f[0]; $label = _t($f[1], $f[2]); $req = !empty($f['req']); $ro = !empty($f['readonly']);
$full = !empty($f['full']) || $type === 'textarea';
?>
<div class="fg <?= $full ? 'full' : '' ?>">
  <label><?= h($label) ?><?= $req ? ' <span class="req">*</span>' : '' ?></label>
  <?php if ($ro): ?>
    <div><?= CrudDefs::display($f, $value, $pid ?? null) ?></div>
  <?php elseif ($type === 'textarea'): ?>
    <textarea name="<?= h($name) ?>" <?= $req ? 'required' : '' ?>><?= h($value) ?></textarea>
  <?php elseif ($type === 'check'): ?>
    <label class="chk"><input type="checkbox" name="<?= h($name) ?>" value="1" <?= $value ? 'checked' : '' ?>> <?= _t('نعم', 'Yes') ?></label>
  <?php elseif (in_array($type, ['number', 'money'], true)): ?>
    <input type="number" step="<?= $type === 'money' ? '0.01' : 'any' ?>" name="<?= h($name) ?>" value="<?= h($value) ?>" <?= $req ? 'required' : '' ?> dir="ltr">
  <?php elseif ($type === 'date'): ?>
    <input type="date" name="<?= h($name) ?>" value="<?= h($value ? substr((string) $value, 0, 10) : '') ?>" <?= $req ? 'required' : '' ?>>
  <?php elseif ($type === 'color'): ?>
    <input type="text" name="<?= h($name) ?>" value="<?= h($value) ?>" placeholder="#0b5c4b" dir="ltr">
  <?php elseif ($type === 'text'): ?>
    <input type="text" name="<?= h($name) ?>" value="<?= h($value) ?>" <?= $req ? 'required' : '' ?>>
  <?php else: ?>
    <select name="<?= h($name) ?>" <?= $req ? 'required' : '' ?>><?= select_options(CrudDefs::options($type, $pid ?? null), $value, !$req || $value === null) ?></select>
  <?php endif; ?>
</div>
