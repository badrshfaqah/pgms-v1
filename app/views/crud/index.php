<?php
/** @var array $d @var ?array $p @var array $rows @var bool $canEdit */
$pid = $p['id'] ?? null;
$label = function ($k) use ($d) {
    if (isset($d['fields'][$k])) return _t($d['fields'][$k][1], $d['fields'][$k][2]);
    return ['score' => _t('الدرجة', 'Score'), 'created_at' => _t('التاريخ', 'Date'), 'created_by' => _t('بواسطة', 'By'), 'source' => _t('المصدر', 'Source')][$k] ?? $k;
};
if ($p) { $tab = $d['tab']; include APP . '/views/partials/project_header.php'; }
?>
<div class="ph">
  <div><h1><?= h(_t($d['title'][0], $d['title'][1])) ?></h1>
  <?php if ($p && $d['tab'] === 'risks'): ?><div class="sub"><a href="<?= url('crud/index', ['e' => 'risks', 'project_id' => $pid]) ?>"><?= _t('المخاطر', 'Risks') ?></a> · <a href="<?= url('crud/index', ['e' => 'issues', 'project_id' => $pid]) ?>"><?= _t('المشكلات والعوائق', 'Issues') ?></a></div><?php endif; ?>
  </div>
  <div class="ph-actions">
    <?php if (!empty($d['filter'])): ?>
      <form method="get" class="inline"><input type="hidden" name="r" value="crud/index"><input type="hidden" name="e" value="<?= h($d['key']) ?>">
      <select name="f" class="autosubmit"><?= select_options(CrudDefs::options($d['fields'][$d['filter']][0]), req('f'), true, _t('الكل', 'All')) ?></select></form>
    <?php endif; ?>
    <?php if ($canEdit): ?><a class="btn primary" href="<?= url('crud/form', ['e' => $d['key'], 'project_id' => $pid, 'type' => req('f')]) ?>"><?= icon('plus') ?><?= _t('إضافة', 'Add') ?> <?= h(_t($d['single'][0], $d['single'][1])) ?></a><?php endif; ?>
  </div>
</div>
<?php if ($p && $d['key'] === 'risks' && $rows): ?>
<div class="grid g21 mb">
  <div class="card"><div class="card-h"><h3><?= _t('مصفوفة المخاطر (الاحتمالية × الأثر)', 'Risk heat map (P × I)') ?></h3></div><div class="card-b">
    <div class="heat">
      <?php for ($pr = 5; $pr >= 1; $pr--): ?><div class="ax"><?= $pr ?></div>
        <?php for ($im = 1; $im <= 5; $im++): $n = count(array_filter($rows, fn($r) => (int) $r['probability'] === $pr && (int) $r['impact'] === $im && in_array($r['status'], ['open', 'mitigating'], true))); $s = $pr * $im; $bg = $s >= 15 ? '#fca5a5' : ($s >= 8 ? '#fde68a' : '#bbf7d0'); ?>
          <div style="background:<?= $bg ?>;font-weight:<?= $n ? 700 : 400 ?>"><?= $n ?: '' ?></div>
        <?php endfor; ?>
      <?php endfor; ?>
      <div class="ax"></div><?php for ($im = 1; $im <= 5; $im++): ?><div class="ax"><?= $im ?></div><?php endfor; ?>
    </div><div class="help muted" style="font-size:11px;margin-top:6px"><?= _t('العمودي: الاحتمالية — الأفقي: الأثر', 'Vertical: probability — Horizontal: impact') ?></div>
  </div></div>
  <div class="card"><div class="card-h"><h3><?= _t('ملخص', 'Summary') ?></h3></div><div class="card-b">
    <?php $open = array_filter($rows, fn($r) => in_array($r['status'], ['open', 'mitigating'], true)); ?>
    <div class="kpi mb"><div class="lbl"><?= _t('مخاطر مفتوحة', 'Open risks') ?></div><div class="val"><?= count($open) ?></div></div>
    <div class="kpi k-red"><div class="lbl"><?= _t('حرجة (≥ 15)', 'Critical (≥ 15)') ?></div><div class="val"><?= count(array_filter($open, fn($r) => $r['score'] >= 15)) ?></div></div>
  </div></div>
</div>
<?php endif; ?>
<div class="card"><div class="card-b p0 tbl-wrap">
<?php if (!$rows): ?><div class="empty"><?= _t('لا توجد سجلات', 'No records') ?></div><?php else: ?>
<table class="tbl">
  <thead><tr><?php foreach ($d['list'] as $k): ?><th><?= h($label($k)) ?></th><?php endforeach; ?><th></th></tr></thead>
  <tbody>
  <?php foreach ($rows as $r): ?>
    <tr>
      <?php foreach ($d['list'] as $i => $k): ?>
        <td<?= in_array($d['fields'][$k][0] ?? '', ['money', 'number'], true) ? ' class="num"' : '' ?>>
          <?php if ($i === 0): ?><a href="<?= url('crud/view', ['e' => $d['key'], 'id' => $r['id']]) ?>"><?php endif; ?>
          <?php if ($k === 'score'): $s = (int) $r['score']; ?><span class="badge <?= $s >= 15 ? 'b-red' : ($s >= 8 ? 'b-amber' : 'b-green') ?>"><?= $s ?></span>
          <?php elseif ($k === 'created_at'): ?><?= fmt_date($r[$k]) ?>
          <?php elseif ($k === 'created_by'): ?><?= h(user_name((int) $r[$k])) ?>
          <?php elseif ($k === 'source'): ?><span class="tag"><?= h($r[$k] === 'manual' ? _t('يدوي', 'Manual') : _t('تكامل', 'Integration')) ?></span>
          <?php elseif (isset($d['fields'][$k])): ?><?= CrudDefs::display($d['fields'][$k], $r[$k], $pid) ?>
          <?php else: ?><?= h($r[$k] ?? '') ?><?php endif; ?>
          <?php if ($i === 0): ?></a><?php endif; ?>
        </td>
      <?php endforeach; ?>
      <td class="actions">
        <?php if ($canEdit && (empty($d['editable_status']) || in_array($r['status'], $d['editable_status'], true))): ?>
          <a class="btn sm" href="<?= url('crud/form', ['e' => $d['key'], 'id' => $r['id']]) ?>"><?= icon('edit') ?></a>
          <form method="post" action="<?= url('crud/delete', ['e' => $d['key'], 'id' => $r['id']]) ?>" class="inline" data-confirm="<?= h(_t('تأكيد الحذف؟', 'Confirm delete?')) ?>"><?= csrf_field() ?><button class="btn sm danger"><?= icon('trash') ?></button></form>
        <?php endif; ?>
      </td>
    </tr>
  <?php endforeach; ?>
  </tbody>
</table>
<?php endif; ?>
</div></div>
