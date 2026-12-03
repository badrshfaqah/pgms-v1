<?php
$types = enum_options('entity_type'); $matrix = [];
foreach ($byType as $r) $matrix[$r['entity_type']][$r['status']] = (int) $r['n'];
$cycleC = ['type' => 'bar', 'unit' => _t(' ي', 'd'), 'labels' => array_map(fn($k) => st('entity_type', $k), array_keys($cycle)), 'series' => [['name' => _t('متوسط زمن الاعتماد (أيام)', 'Avg cycle (days)'), 'data' => array_map(fn($v) => round(array_sum($v) / count($v), 1), array_values($cycle)), 'color' => '#6d28d9']]];
$auditC = ['type' => 'line', 'labels' => array_map(fn($a) => substr($a['d'], 5), $audit), 'series' => [['name' => _t('العمليات', 'Events'), 'data' => array_map(fn($a) => (int) $a['n'], $audit)]]];
$overall = Compliance::overall($compliance);
?>
<div class="ph"><div><h1><?= _t('لوحة الحوكمة والرقابة', 'Governance & control dashboard') ?></h1><div class="sub"><?= _t('الالتزام بالإجراءات والاعتمادات، المخاطر والتغييرات، ومتطلبات الامتثال', 'Procedural compliance, approvals, risks, changes & compliance') ?></div></div></div>
<?php include APP . '/views/partials/dash_filters.php'; ?>
<div class="grid g6 mb">
  <a class="kpi <?= $overall >= 75 ? 'k-green' : ($overall >= 40 ? 'k-amber' : 'k-red') ?>" href="<?= url('compliance/index') ?>"><div class="lbl"><?= _t('استيفاء معيار 5.11.2', 'DGA 5.11.2 readiness') ?></div><div class="val"><?= $overall ?>%</div></a>
  <div class="kpi k-red"><div class="lbl"><?= _t('اعتمادات تجاوزت المهلة', 'Overdue approvals') ?></div><div class="val"><?= $overdue ?></div><div class="hint"><?= $escalated ?> <?= _t('مُصعَّدة', 'escalated') ?></div></div>
  <div class="kpi k-green"><div class="lbl"><?= _t('مواثيق معتمدة', 'Approved charters') ?></div><div class="val"><?= $charters['approved'] ?>/<?= array_sum($charters) ?></div></div>
  <div class="kpi k-blue"><div class="lbl"><?= _t('خطط معتمدة', 'Approved plans') ?></div><div class="val"><?= $plans['approved'] ?>/<?= array_sum($plans) ?></div></div>
  <div class="kpi k-purple"><div class="lbl"><?= _t('طلبات تغيير', 'Change requests') ?></div><div class="val"><?= array_sum(array_column($changes, 'n')) ?></div></div>
  <div class="kpi"><div class="lbl"><?= _t('عمليات مسجلة (30 يومًا)', 'Audit events (30d)') ?></div><div class="val"><?= array_sum(array_column($audit, 'n')) ?></div></div>
</div>
<div class="grid g2 mb">
  <div class="card"><div class="card-h"><h3><?= _t('الاعتمادات حسب النوع والحالة (منذ', 'Approvals by type & status (since') ?> <?= h($from) ?>)</h3></div><div class="card-b p0"><table class="tbl compact"><thead><tr><th><?= _t('النوع', 'Type') ?></th><?php foreach (['pending', 'approved', 'returned', 'rejected'] as $s): ?><th class="num"><?= st('approval_status', $s) ?></th><?php endforeach; ?></tr></thead>
    <?php foreach ($types as $k => $l): ?><tr><td><?= h($l) ?></td><?php foreach (['pending', 'approved', 'returned', 'rejected'] as $s): ?><td class="num"><?= $matrix[$k][$s] ?? 0 ?></td><?php endforeach; ?></tr><?php endforeach; ?></table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('متوسط زمن دورة الاعتماد', 'Average approval cycle time') ?></h3></div><div class="card-b"><?php if ($cycle): ?><div class="chart" data-chart='<?= h(json_encode($cycleC, JSON_UNESCAPED_UNICODE)) ?>'></div><?php else: ?><div class="empty">—</div><?php endif; ?></div></div>
</div>
<div class="grid g3 mb">
  <div class="card"><div class="card-h"><h3><?= _t('مصفوفة المخاطر المفتوحة', 'Open risk heat map') ?></h3></div><div class="card-b"><div class="heat">
    <?php for ($p = 5; $p >= 1; $p--): ?><div class="ax"><?= $p ?></div><?php for ($i = 1; $i <= 5; $i++): $s = $p * $i; $n = $heat[$p][$i] ?? 0; ?><div style="background:<?= $s >= 15 ? '#fca5a5' : ($s >= 8 ? '#fde68a' : '#bbf7d0') ?>;font-weight:<?= $n ? 700 : 400 ?>"><?= $n ?: '' ?></div><?php endfor; ?><?php endfor; ?>
    <div class="ax"></div><?php for ($i = 1; $i <= 5; $i++): ?><div class="ax"><?= $i ?></div><?php endfor; ?></div></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('حالة متطلبات 5.11.2', '5.11.2 requirements') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($compliance as $c): ?><tr><td><a href="<?= url('compliance/requirement', ['id' => $c['req']['id']]) ?>"><?= h($c['req']['code']) ?></a></td><td style="min-width:120px"><?= progress_bar($c['score']) ?></td></tr><?php endforeach; ?></table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('نشاط سجل التدقيق', 'Audit activity') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($auditC, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
</div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('طلبات التغيير حسب الحالة', 'Changes by status') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($changes as $c): ?><tr><td><?= badge('change_status', $c['status']) ?></td><td class="num"><?= (int) $c['n'] ?></td></tr><?php endforeach; ?><?php if (!$changes): ?><tr><td class="empty">—</td></tr><?php endif; ?></table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('آخر تغييرات الصلاحيات وفرق المشاريع', 'Latest permission & team changes') ?></h3><?php if (can('audit.view')): ?><a href="<?= url('admin/audit', ['q' => 'perm']) ?>"><?= _t('السجل', 'Log') ?></a><?php endif; ?></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($permChanges as $l): ?><tr><td><code><?= h($l['action']) ?></code></td><td><?= h(user_name((int) $l['user_id'])) ?></td><td><small><?= fmt_dt($l['created_at']) ?></small></td></tr><?php endforeach; ?><?php if (!$permChanges): ?><tr><td class="empty">—</td></tr><?php endif; ?></table></div></div>
</div>
