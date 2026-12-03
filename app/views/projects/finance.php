<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id']; $canF = can('finance.manage', $pid);
$cum = 0; $labels = []; $vals = []; foreach ($monthly as $m) { $cum += $m['ac']; $labels[] = $m['m']; $vals[] = round($cum); }
?>
<div class="ph"><div><h1><?= _t('الإدارة المالية للمشروع', 'Project finance') ?></h1><div class="sub"><?= _t('وحدة مساندة لمتابعة الأداء المالي، قابلة للتكامل مع الأنظمة المالية والمشتريات (المصدر يظهر لكل حركة).', 'Supporting module, integrable with finance & procurement systems.') ?></div></div></div>
<div class="grid g6 mb">
  <div class="kpi"><div class="lbl"><?= _t('الميزانية التقديرية', 'Estimated') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['estimated']) ?></div></div>
  <div class="kpi k-blue"><div class="lbl"><?= _t('الميزانية المعتمدة', 'Approved') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['approved']) ?></div></div>
  <div class="kpi k-purple"><div class="lbl"><?= _t('الالتزامات', 'Commitments') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['committed']) ?></div></div>
  <div class="kpi k-amber"><div class="lbl"><?= _t('التكلفة الفعلية (مصروفات + دفعات)', 'Actual cost') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['actual_cost']) ?></div><div class="hint"><?= $fin['burn'] ?>%</div></div>
  <div class="kpi <?= $fin['remaining'] < 0 ? 'k-red' : 'k-green' ?>"><div class="lbl"><?= _t('المتبقي', 'Remaining') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['remaining']) ?></div></div>
  <div class="kpi"><div class="lbl"><?= _t('القيمة المكتسبة EV / CPI', 'EV / CPI') ?></div><div class="val" style="font-size:18px"><?= fmt_money($fin['ev']) ?></div><div class="hint">CPI <?= $fin['cpi'] !== null ? fmt_num($fin['cpi'], 2) : '—' ?></div></div>
</div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('الميزانية مقابل الالتزامات والفعلي', 'Budget vs commitments vs actual') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode(['type' => 'bar', 'labels' => [_t('معتمدة', 'Approved'), _t('التزامات', 'Committed'), _t('فعلي', 'Actual'), 'EV'], 'series' => [['name' => '', 'data' => [$fin['approved'], $fin['committed'], $fin['actual_cost'], $fin['ev']]]]], JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('التكلفة الفعلية التراكمية', 'Cumulative actual cost') ?></h3></div><div class="card-b"><div class="chart" data-chart='<?= h(json_encode(['type' => 'line', 'labels' => $labels, 'series' => [['name' => _t('تراكمي', 'Cumulative'), 'data' => $vals]]], JSON_UNESCAPED_UNICODE)) ?>'></div></div></div>
</div>
<?php foreach ([['budget', _t('بنود الميزانية', 'Budget lines'), $budget, ['category' => _t('التصنيف', 'Category'), 'description' => _t('الوصف', 'Description'), 'estimated' => _t('التقديرية', 'Estimated'), 'approved' => _t('المعتمدة', 'Approved'), 'fiscal_year' => _t('السنة', 'Year')]], ['contracts', _t('العقود والموردون', 'Contracts'), $contracts, ['contract_no' => _t('رقم العقد', 'No.'), 'title' => _t('الموضوع', 'Title'), 'vendor' => _t('المورد', 'Vendor'), 'value' => _t('القيمة', 'Value'), 'end_date' => _t('النهاية', 'End'), 'status' => _t('الحالة', 'Status')]], ['costs', _t('الحركات المالية', 'Financial entries'), $costs, ['cost_date' => _t('التاريخ', 'Date'), 'cost_type' => _t('النوع', 'Type'), 'amount' => _t('المبلغ', 'Amount'), 'description' => _t('البيان', 'Description'), 'source' => _t('المصدر', 'Source')]]] as [$e, $t, $rows, $cols]): ?>
<div class="card"><div class="card-h"><h3><?= h($t) ?></h3><div><?php if ($canF): ?><a class="btn sm primary" href="<?= url('crud/form', ['e' => $e, 'project_id' => $pid]) ?>"><?= icon('plus') ?><?= _t('إضافة', 'Add') ?></a><?php endif; ?> <a class="btn sm" href="<?= url('crud/index', ['e' => $e, 'project_id' => $pid]) ?>"><?= _t('إدارة', 'Manage') ?></a></div></div><div class="card-b p0 tbl-wrap"><table class="tbl compact">
<thead><tr><?php foreach ($cols as $l): ?><th><?= h($l) ?></th><?php endforeach; ?></tr></thead>
<?php foreach ($rows as $r): ?><tr><?php foreach ($cols as $k => $l): $v = $r[$k]; ?><td class="<?= in_array($k, ['estimated', 'approved', 'value', 'amount'], true) ? 'num' : '' ?>"><?php
 if (in_array($k, ['estimated', 'approved', 'value', 'amount'], true)) echo fmt_money($v);
 elseif ($k === 'status') echo badge('contract_status', $v);
 elseif ($k === 'cost_type') echo badge('cost_type', $v);
 elseif ($k === 'source') echo '<span class="tag">' . h($v === 'manual' ? _t('يدوي', 'Manual') : _t('تكامل', 'Integration')) . '</span>';
 elseif (str_ends_with($k, '_date')) echo fmt_date($v);
 else echo h($v); ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php if (!$rows): ?><tr><td colspan="<?= count($cols) ?>" class="empty">—</td></tr><?php endif; ?>
</table></div></div>
<?php endforeach; ?>
