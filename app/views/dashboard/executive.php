<?php
$red = array_filter($active, fn($p) => $p['health'] === 'red'); $amber = array_filter($active, fn($p) => $p['health'] === 'amber'); $green = array_filter($active, fn($p) => $p['health'] === 'green');
$qs = array_filter(['unit_id' => req('unit_id'), 'portfolio_id' => req('portfolio_id'), 'category_id' => req('category_id')]);
$donut = ['type' => 'donut', 'centerLabel' => _t('مشروع نشط', 'active'), 'items' => [['label' => st('health', 'green'), 'value' => count($green), 'color' => '#15803d', 'href' => url('projects/index', $qs + ['health' => 'green'])], ['label' => st('health', 'amber'), 'value' => count($amber), 'color' => '#f59e0b', 'href' => url('projects/index', $qs + ['health' => 'amber'])], ['label' => st('health', 'red'), 'value' => count($red), 'color' => '#b91c1c', 'href' => url('projects/index', $qs + ['health' => 'red'])]]];
$pfChart = ['type' => 'bar', 'unit' => '%', 'max' => 100, 'labels' => array_column($byPortfolio, 'name'), 'series' => [['name' => _t('مخطط', 'Planned'), 'data' => array_column($byPortfolio, 'planned'), 'color' => '#94a3b8'], ['name' => _t('فعلي', 'Actual'), 'data' => array_column($byPortfolio, 'actual'), 'color' => '#0b5c4b'], ['name' => _t('معتمد', 'Approved'), 'data' => array_column($byPortfolio, 'approved'), 'color' => '#c59d5f']]];
$trendC = ['type' => 'line', 'unit' => '%', 'max' => 100, 'labels' => array_map(fn($s) => substr($s['snap_date'], 5), $trend), 'series' => [['name' => _t('مخطط', 'Planned'), 'data' => array_map(fn($s) => (float) $s['planned'], $trend), 'color' => '#64748b', 'dash' => 1], ['name' => _t('فعلي', 'Actual'), 'data' => array_map(fn($s) => (float) $s['actual'], $trend), 'color' => '#0b5c4b'], ['name' => _t('معتمد', 'Approved'), 'data' => array_map(fn($s) => (float) $s['approved'], $trend), 'color' => '#c59d5f']]];
$top = ['type' => 'hbar', 'max' => 100, 'unit' => '%', 'items' => array_map(fn($p) => ['label' => ln($p), 'value' => (float) $p['progress_actual'], 'marker' => (float) $p['progress_planned'], 'color' => ['green' => '#15803d', 'amber' => '#f59e0b', 'red' => '#b91c1c'][$p['health']] ?? '#0b5c4b', 'href' => url('projects/view', ['id' => $p['id']])], array_values($active))];
$catC = ['type' => 'donut', 'size' => 150, 'items' => array_map(fn($k, $v) => ['label' => $k, 'value' => $v], array_keys($byCat), $byCat)];
?>
<div class="ph"><div><h1><?= _t('لوحة الإدارة العليا', 'Executive dashboard') ?></h1><div class="sub"><?= _t('الصورة الشاملة لأداء المشاريع داخل الهيئة – جميع المؤشرات محسوبة من البيانات الفعلية', 'Organisation-wide view – all indicators computed from live data') ?></div></div><div class="ph-actions"><a class="btn" href="<?= url('reports/create', ['type' => 'executive']) ?>"><?= icon('file') ?><?= _t('إصدار تقرير تنفيذي', 'Issue executive report') ?></a><a class="btn" href="#" data-print><?= icon('print') ?></a></div></div>
<?php include APP . '/views/partials/dash_filters.php'; ?>
<div class="grid g6 mb">
  <a class="kpi" href="<?= url('projects/index', $qs) ?>"><div class="lbl"><?= _t('المشاريع النشطة', 'Active projects') ?></div><div class="val"><?= count($active) ?></div><div class="hint"><?= count($projects) ?> <?= _t('إجمالًا', 'total') ?></div></a>
  <div class="kpi k-blue"><div class="lbl"><?= _t('الإنجاز المخطط', 'Planned') ?></div><div class="val"><?= fmt_pct($agg['planned']) ?></div></div>
  <div class="kpi"><div class="lbl"><?= _t('الإنجاز الفعلي', 'Actual') ?></div><div class="val"><?= fmt_pct($agg['actual']) ?></div><div class="hint" style="color:<?= $agg['actual'] < $agg['planned'] ? 'var(--red)' : 'var(--green)' ?>"><?= fmt_pct($agg['actual'] - $agg['planned']) ?></div></div>
  <div class="kpi k-green"><div class="lbl"><?= _t('الإنجاز المعتمد', 'Approved') ?></div><div class="val"><?= fmt_pct($agg['approved']) ?></div></div>
  <a class="kpi k-red" href="<?= url('projects/index', $qs + ['health' => 'red']) ?>"><div class="lbl"><?= _t('مشاريع متعثرة', 'Off-track') ?></div><div class="val"><?= count($red) ?></div><div class="hint"><?= count($amber) ?> <?= _t('تحتاج انتباه', 'at risk') ?></div></a>
  <a class="kpi k-purple" href="<?= url('approvals/index') ?>"><div class="lbl"><?= _t('قرارات مطلوبة', 'Decisions pending') ?></div><div class="val"><?= count($decisions) ?></div></a>
</div>
<div class="grid g3 mb">
  <div class="card"><div class="card-h"><h3><?= _t('المؤشر العام للمشاريع', 'Project health') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($donut, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('الأداء المالي', 'Financial performance') ?></h3></div><div class="card-b">
    <div class="chart" style="min-height:120px" data-chart='<?= h(json_encode(['type' => 'gauge', 'value' => $budget > 0 ? 100 * $actual / $budget : 0, 'marker' => $agg['actual'], 'label' => _t('نسبة الصرف', 'Burn rate'), 'color' => '#c59d5f'], JSON_UNESCAPED_UNICODE)) ?>'></div>
    <table class="tbl compact"><tr><td><?= _t('الميزانيات المعتمدة', 'Approved budgets') ?></td><td class="num"><b><?= fmt_money($budget) ?></b></td></tr><tr><td><?= _t('الالتزامات', 'Commitments') ?></td><td class="num"><?= fmt_money($committed) ?></td></tr><tr><td><?= _t('التكلفة الفعلية', 'Actual cost') ?></td><td class="num"><?= fmt_money($actual) ?></td></tr></table>
  </div></div>
  <div class="card"><div class="card-h"><h3><?= _t('المشاريع حسب التصنيف', 'By category') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($catC, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
</div>
<div class="grid g2 mb">
  <div class="card"><div class="card-h"><h3><?= _t('تطور الإنجاز على مستوى الهيئة', 'Organisation progress trend') ?></h3></div><div class="card-b"><?php if ($trend): ?><div class="chart" data-chart='<?= h(json_encode($trendC, JSON_UNESCAPED_UNICODE)) ?>'></div><?php else: ?><div class="empty"><?= _t('تتكون البيانات التاريخية يوميًا عبر المهمة المجدولة', 'History builds daily via the scheduler') ?></div><?php endif; ?></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('الأداء حسب المحفظة', 'By portfolio') ?></h3></div><div class="card-b"><?php if ($byPortfolio): ?><div class="chart" data-chart='<?= h(json_encode($pfChart, JSON_UNESCAPED_UNICODE)) ?>'></div><?php else: ?><div class="empty">—</div><?php endif; ?></div></div>
</div>
<div class="card"><div class="card-h"><h3><?= _t('إنجاز المشاريع (الخط = المخطط) – اضغط للتفاصيل', 'Project progress (line = planned) – click to drill down') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode($top, JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= icon('alert') ?> <?= _t('المشاريع المتعثرة', 'Off-track projects') ?></h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach (array_merge($red, $amber) as $p): ?><tr><td><?= health_dot($p['health']) ?> <a href="<?= url('projects/view', ['id' => $p['id']]) ?>"><?= h(ln($p)) ?></a><br><small><?= h(user_name((int) $p['manager_id'])) ?></small></td><td class="num"><?= fmt_pct($p['progress_actual']) ?> / <?= fmt_pct($p['progress_planned']) ?></td><td class="num" style="color:var(--red)"><?= fmt_pct($p['progress_actual'] - $p['progress_planned']) ?></td><td class="num"><small><?= fmt_date($p['forecast_end']) ?></small></td></tr><?php endforeach; ?>
    <?php if (!$red && !$amber): ?><tr><td class="empty"><?= _t('لا توجد مشاريع متعثرة', 'None') ?></td></tr><?php endif; ?>
  </table></div></div>
  <div class="card"><div class="card-h"><h3><?= icon('check') ?> <?= _t('القرارات المطلوبة من الإدارة', 'Decisions required') ?></h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach ($decisions as $a): ?><tr><td><a href="<?= url('approvals/view', ['id' => $a['id']]) ?>"><?= h($a['title']) ?></a></td><td><span class="tag"><?= st('entity_type', $a['entity_type']) ?></span></td><td class="num"><small><?= fmt_date($a['submitted_at']) ?></small></td></tr><?php endforeach; ?>
    <?php if (!$decisions): ?><tr><td class="empty">—</td></tr><?php endif; ?>
  </table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('المخاطر الحرجة', 'Critical risks') ?></h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach ($risks as $r): ?><tr><td><?= h($r['title']) ?><br><small><?= h($r['pname']) ?></small></td><td class="num"><span class="badge <?= $r['score'] >= 15 ? 'b-red' : 'b-amber' ?>"><?= (int) $r['score'] ?></span></td></tr><?php endforeach; ?>
    <?php if (!$risks): ?><tr><td class="empty">—</td></tr><?php endif; ?>
  </table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('الإنجاز المتحقق خلال الفترة', 'Progress achieved in period') ?> (<?= h($from) ?> → <?= h($to) ?>)</h3></div><div class="card-b p0"><table class="tbl compact">
    <?php foreach (array_slice($gains, 0, 10) as $g): ?><tr><td><a href="<?= url('projects/view', ['id' => $g['p']['id']]) ?>"><?= h(ln($g['p'])) ?></a></td><td class="num"><b style="color:<?= $g['gain'] > 0 ? 'var(--green)' : 'var(--muted)' ?>"><?= $g['gain'] > 0 ? '+' : '' ?><?= fmt_pct($g['gain']) ?></b></td></tr><?php endforeach; ?>
  </table></div></div>
</div>
<?php if ($msDue): ?><div class="card"><div class="card-h"><h3><?= _t('المعالم المستحقة خلال 30 يومًا أو المتأخرة', 'Milestones due within 30 days or late') ?></h3></div><div class="card-b p0"><table class="tbl compact"><?php foreach ($msDue as $m): ?><tr><td>◆ <?= h($m['name']) ?></td><td><small><?= h($m['pname']) ?></small></td><td><?= fmt_date($m['planned_date']) ?></td><td><?= badge('ms_status', $m['status']) ?></td><td style="min-width:140px"><?= progress_bar($m['progress_actual'], $m['progress_planned']) ?></td></tr><?php endforeach; ?></table></div></div><?php endif; ?>
