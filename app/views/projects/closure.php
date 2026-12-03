<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id']; $allOk = !in_array(false, array_column($checks, 1), true);
?>
<div class="ph"><div><h1><?= _t('إغلاق المشروع وقياس المنافع', 'Closure & benefits realisation') ?></h1></div>
<div class="ph-actions">
  <?php if (can('projects.close', $pid) && !in_array($p['status'], ['closed'], true) && (!$appr || !in_array($appr['status'], ['pending'], true))): ?><form method="post" action="<?= url('projects/closure_submit', ['id' => $pid]) ?>" class="inline" data-confirm="<?= h(_t('إرسال طلب إغلاق المشروع للاعتماد؟', 'Submit closure request?')) ?>"><?= csrf_field() ?><button class="btn primary" <?= $checks[0][1] ? '' : 'disabled' ?>><?= icon('check') ?><?= _t('طلب إغلاق المشروع', 'Request closure') ?></button></form><?php endif; ?>
  <a class="btn gold" href="<?= url('reports/create', ['project_id' => $pid, 'final' => 1]) ?>"><?= icon('file') ?><?= _t('التقرير الختامي', 'Final report') ?></a>
</div></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('قائمة التحقق قبل الإغلاق', 'Closure checklist') ?></h3><?= $allOk ? '<span class="badge b-green">' . _t('مكتملة', 'Complete') . '</span>' : '' ?></div><div class="card-b"><ul class="checks">
    <?php foreach ($checks as $i => [$l, $ok]): ?><li class="<?= $ok ? 'pass' : 'fail' ?>"><span class="st"><?= $ok ? '✓' : '✗' ?></span><span><?= h($l) ?><?= $i === 0 ? ' <b>(' . _t('شرط إلزامي', 'mandatory') . ')</b>' : '' ?></span></li><?php endforeach; ?>
  </ul></div></div>
  <div><?php include APP . '/views/partials/approval_box.php'; ?></div>
</div>
<div class="card"><div class="card-h"><h3><?= icon('target') ?> <?= _t('المنافع والآثار المؤسسية (مقارنة بالمستهدف عند التأسيس)', 'Benefits vs targets') ?></h3><?php if (can('benefits.manage', $pid)): ?><a class="btn sm primary" href="<?= url('crud/form', ['e' => 'benefits', 'project_id' => $pid]) ?>"><?= icon('plus') ?><?= _t('إضافة منفعة', 'Add benefit') ?></a><?php endif; ?></div><div class="card-b p0 tbl-wrap"><table class="tbl">
  <thead><tr><th><?= _t('المنفعة', 'Benefit') ?></th><th><?= _t('المؤشر', 'KPI') ?></th><th class="num"><?= _t('خط الأساس', 'Baseline') ?></th><th class="num"><?= _t('المستهدف', 'Target') ?></th><th class="num"><?= _t('المتحقق', 'Actual') ?></th><th><?= _t('نسبة التحقق', 'Realisation') ?></th><th><?= _t('الحالة', 'Status') ?></th></tr></thead>
  <?php foreach ($benefits as $b): $den = (float) $b['target'] - (float) $b['baseline']; $real = $b['actual'] !== null && $den != 0 ? 100 * ((float) $b['actual'] - (float) $b['baseline']) / $den : null; ?><tr><td><a href="<?= url('crud/form', ['e' => 'benefits', 'id' => $b['id']]) ?>"><?= h($b['name']) ?></a></td><td><?= h($b['kpi']) ?></td><td class="num"><?= h($b['baseline']) ?></td><td class="num"><?= h($b['target']) ?></td><td class="num"><?= h($b['actual'] ?? '—') ?></td><td style="min-width:140px"><?= $real === null ? '—' : progress_bar(max(0, min(100, $real))) ?></td><td><?= badge('benefit_status', $b['status']) ?></td></tr><?php endforeach; ?>
  <?php if (!$benefits): ?><tr><td colspan="7" class="empty">—</td></tr><?php endif; ?>
</table></div></div>
<div class="card"><div class="card-h"><h3><?= _t('الدروس المستفادة', 'Lessons learned') ?></h3><?php if (can('benefits.manage', $pid)): ?><a class="btn sm primary" href="<?= url('crud/form', ['e' => 'lessons', 'project_id' => $pid]) ?>"><?= icon('plus') ?><?= _t('إضافة', 'Add') ?></a><?php endif; ?></div><div class="card-b p0"><table class="tbl">
  <?php foreach ($lessons as $l): ?><tr><td><span class="tag"><?= h($l['category']) ?></span></td><td><?= nl2br(h($l['description'])) ?></td><td><b><?= _t('التوصية', 'Recommendation') ?>:</b> <?= nl2br(h($l['recommendation'])) ?></td></tr><?php endforeach; ?>
  <?php if (!$lessons): ?><tr><td class="empty">—</td></tr><?php endif; ?>
</table></div></div>
