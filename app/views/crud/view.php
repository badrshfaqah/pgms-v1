<?php
/** @var array $d @var ?array $p @var array $row @var ?array $appr @var bool $canEdit */
$pid = $p['id'] ?? null;
if ($p) { $tab = $d['tab']; include APP . '/views/partials/project_header.php'; }
$editable = $canEdit && (empty($d['editable_status']) || in_array($row['status'], $d['editable_status'], true));
?>
<div class="ph">
  <h1><?= h(_t($d['single'][0], $d['single'][1])) ?>: <?= h($row['title'] ?? $row['name'] ?? $row['name_ar'] ?? ('#' . $row['id'])) ?></h1>
  <div class="ph-actions">
    <?php if ($editable): ?>
      <a class="btn" href="<?= url('crud/form', ['e' => $d['key'], 'id' => $row['id']]) ?>"><?= icon('edit') ?><?= _t('تعديل', 'Edit') ?></a>
      <?php if (!empty($d['workflow'])): ?>
        <form method="post" action="<?= url('crud/submit', ['e' => $d['key'], 'id' => $row['id']]) ?>" class="inline" data-confirm="<?= h(_t('إرسال للاعتماد؟ لن يمكن التعديل أثناء الاعتماد.', 'Submit for approval?')) ?>"><?= csrf_field() ?><button class="btn primary"><?= icon('check') ?><?= _t('إرسال للاعتماد', 'Submit for approval') ?></button></form>
      <?php endif; ?>
    <?php endif; ?>
    <a class="btn" href="<?= $p ? url('crud/index', ['e' => $d['key'], 'project_id' => $pid]) : url('crud/index', ['e' => $d['key']]) ?>"><?= _t('رجوع', 'Back') ?></a>
  </div>
</div>
<div class="grid g21">
  <div class="card"><div class="card-b">
    <dl class="dl">
      <?php foreach ($d['fields'] as $k => $f): ?><dt><?= h(_t($f[1], $f[2])) ?></dt><dd><?= $f[0] === 'textarea' ? nl2br(h($row[$k] ?? '—')) : CrudDefs::display($f, $row[$k] ?? null, $pid) ?></dd><?php endforeach; ?>
      <?php if (isset($row['score'])): ?><dt><?= _t('درجة الخطر', 'Risk score') ?></dt><dd><b><?= (int) $row['score'] ?></b></dd><?php endif; ?>
    </dl>
  </div></div>
  <div><?php include APP . '/views/partials/approval_box.php'; ?></div>
</div>
