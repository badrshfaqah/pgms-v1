<?php
/** @var array $d @var ?array $p @var array $row */
$pid = $p['id'] ?? null;
if ($p) { $tab = $d['tab']; include APP . '/views/partials/project_header.php'; }
?>
<div class="ph"><h1><?= empty($row['id']) ? _t('إضافة', 'Add') : _t('تعديل', 'Edit') ?> <?= h(_t($d['single'][0], $d['single'][1])) ?></h1></div>
<div class="card"><div class="card-b">
<form method="post" action="<?= url('crud/save', ['e' => $d['key']]) ?>">
  <?= csrf_field() ?>
  <input type="hidden" name="id" value="<?= (int) ($row['id'] ?? 0) ?>">
  <input type="hidden" name="project_id" value="<?= (int) $pid ?>">
  <div class="form-grid">
    <?php foreach ($d['fields'] as $name => $f) { if (!empty($f['readonly']) && empty($row['id'])) continue; $value = $row[$name] ?? ($name === 'type' ? req('type') : null); include APP . '/views/partials/field.php'; } ?>
  </div>
  <div class="form-actions">
    <button class="btn primary"><?= _t('حفظ', 'Save') ?></button>
    <a class="btn" href="<?= $p ? url('crud/index', ['e' => $d['key'], 'project_id' => $pid]) : url('crud/index', ['e' => $d['key']]) ?>"><?= _t('إلغاء', 'Cancel') ?></a>
  </div>
</form>
</div></div>
