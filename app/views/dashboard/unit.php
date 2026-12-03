<?php $items = ['type' => 'hbar', 'max' => 100, 'unit' => '%', 'items' => array_map(fn($p) => ['label' => ln($p), 'value' => (float) $p['progress_actual'], 'marker' => (float) $p['progress_planned'], 'color' => ['green' => '#15803d', 'amber' => '#f59e0b', 'red' => '#b91c1c'][$p['health']] ?? '#0b5c4b', 'href' => url('projects/view', ['id' => $p['id']])], array_values($active))]; ?>
<div class="ph"><div><h1><?= _t('لوحة', 'Dashboard') ?>: <?= h(unit_name($unitId)) ?></h1><div class="sub"><?= _t('المشاريع التابعة للنطاق التنظيمي (شاملة الوحدات الفرعية والمشاريع المشتركة)', 'Projects in this organisational scope (incl. sub-units)') ?></div></div></div>
<?php include APP . '/views/partials/dash_filters.php'; ?>
<div class="grid g4 mb">
  <div class="kpi"><div class="lbl"><?= _t('مشاريع نشطة', 'Active projects') ?></div><div class="val"><?= count($active) ?></div></div>
  <div class="kpi k-blue"><div class="lbl"><?= _t('المخطط / الفعلي', 'Planned / actual') ?></div><div class="val" style="font-size:20px"><?= fmt_pct($agg['planned']) ?> / <?= fmt_pct($agg['actual']) ?></div></div>
  <div class="kpi k-green"><div class="lbl"><?= _t('المعتمد', 'Approved') ?></div><div class="val"><?= fmt_pct($agg['approved']) ?></div></div>
  <div class="kpi k-red"><div class="lbl"><?= _t('متعثرة', 'Off track') ?></div><div class="val"><?= count(array_filter($active, fn($p) => $p['health'] === 'red')) ?></div></div>
</div>
<div class="card"><div class="card-h"><h3><?= _t('إنجاز المشاريع', 'Project progress') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($items, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('أداء فرق العمل من منسوبي النطاق', 'Team performance (unit staff)') ?></h3></div><div class="card-b p0"><table class="tbl compact"><thead><tr><th><?= _t('الموظف', 'Employee') ?></th><th class="num"><?= _t('المهام', 'Tasks') ?></th><th class="num"><?= _t('منجزة', 'Done') ?></th><th class="num"><?= _t('خلال الفترة', 'In period') ?></th><th class="num"><?= _t('متأخرة', 'Late') ?></th></tr></thead>
    <?php foreach ($team as $t): ?><tr><td><?= h(user_name((int) $t['assignee_id'])) ?></td><td class="num"><?= (int) $t['n'] ?></td><td class="num"><?= (int) $t['done'] ?></td><td class="num"><?= (int) $t['done_period'] ?></td><td class="num" style="<?= $t['late'] ? 'color:var(--red);font-weight:700' : '' ?>"><?= (int) $t['late'] ?></td></tr><?php endforeach; ?><?php if (!$team): ?><tr><td colspan="5" class="empty">—</td></tr><?php endif; ?></table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('المخاطر والتحديات', 'Risks & challenges') ?></h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach ($risks as $r): ?><tr><td><?= h($r['title']) ?><br><small><?= h($r['pname']) ?></small></td><td class="num"><span class="badge <?= $r['score'] >= 15 ? 'b-red' : ($r['score'] >= 8 ? 'b-amber' : 'b-green') ?>"><?= (int) $r['score'] ?></span></td></tr><?php endforeach; ?>
    <?php foreach ($issues as $r): ?><tr><td><?= _t('مشكلة', 'Issue') ?>: <?= h($r['title']) ?><br><small><?= h($r['pname']) ?></small></td><td class="num"><?= badge('issue_status', $r['status']) ?></td></tr><?php endforeach; ?>
    <?php if (!$risks && !$issues): ?><tr><td class="empty">—</td></tr><?php endif; ?></table></div></div>
</div>
