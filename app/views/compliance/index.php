<?php $ring = ['type' => 'gauge', 'value' => $overall, 'label' => _t('الجاهزية الإجمالية', 'Overall readiness'), 'color' => $overall >= 75 ? '#15803d' : ($overall >= 40 ? '#f59e0b' : '#b91c1c')]; ?>
<div class="ph"><div><h1><?= _t('مركز الامتثال وقياس التحول الرقمي', 'Compliance & digital transformation center') ?></h1><div class="sub"><?= _t('المعيار 5.11.2: استخدام الأنظمة الرقمية الخاصة بإدارة المشاريع – التقييم آلي من البيانات الفعلية فقط (تُستبعد البيانات الافتراضية والتكاملات التجريبية).', 'Standard 5.11.2 – automatic assessment from real data only (demo data and test integrations excluded).') ?></div></div>
<div class="ph-actions"><?php if (can('compliance.manage')): ?><a class="btn primary" href="<?= url('compliance/pack') ?>"><?= icon('download') ?><?= _t('تصدير حزمة الأدلة (ZIP)', 'Export evidence pack (ZIP)') ?></a><?php endif; ?><a class="btn" href="<?= url('reports/create', ['type' => 'dga']) ?>"><?= icon('file') ?><?= _t('تقرير قياس التحول', 'DGA report') ?></a></div></div>
<div class="grid g12 mb">
  <div class="card"><div class="card-b" style="text-align:center"><div class="chart" style="min-height:120px" data-chart='<?= h(json_encode($ring, JSON_UNESCAPED_UNICODE)) ?>'></div>
    <table class="tbl compact"><?php foreach ($res as $c => $r): ?><tr><td><?= h($c) ?></td><td><?= badge('compliance_status', $r['req']['status']) ?></td><td class="num"><b><?= $r['score'] ?>%</b></td></tr><?php endforeach; ?></table></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('الفجوات والمتطلبات غير المكتملة', 'Gaps & incomplete items') ?></h3></div><div class="card-b"><ul class="checks">
    <?php $gaps = 0; foreach ($res as $c => $r) foreach ($r['checks'] as $ch) if (!$ch['pass']) { $gaps++; ?><li class="fail"><span class="st">✗</span><span><b><?= h($c) ?></b> – <?= h($ch['label']) ?> <small class="muted">(<?= h($ch['value']) ?>)</small></span></li><?php } ?>
    <?php if (!$gaps): ?><li class="pass"><span class="st">✓</span><?= _t('لا توجد فجوات – جميع الفحوص مستوفاة', 'No gaps – all checks pass') ?></li><?php endif; ?>
  </ul></div></div>
</div>
<?php foreach ($res as $code => $r): $q = $r['req']; ?>
<div class="req-card">
  <div class="head"><div style="flex:1"><h3 style="margin:0"><a href="<?= url('compliance/requirement', ['id' => $q['id']]) ?>"><?= _t('المتطلب', 'Requirement') ?> <?= h($code) ?></a> <?= badge('compliance_status', $q['status']) ?></h3><p style="margin:6px 0"><?= h($q['title']) ?></p><small class="muted"><?= _t('مستندات الإثبات المطلوبة', 'Required evidence') ?>: <?= h($q['evidence_needed']) ?></small><br><small class="muted"><?= _t('المسؤول', 'Owner') ?>: <?= h(user_name((int) $q['owner_id'])) ?> · <?= _t('الأدلة', 'Evidence') ?>: <?= $r['evidence_approved'] ?> <?= _t('معتمد من', 'approved of') ?> <?= $r['evidence'] ?> · <?= _t('المقترح آليًا', 'Suggested') ?>: <?= st('compliance_status', $r['suggested']) ?></small></div>
  <div style="min-width:200px"><?= progress_bar($r['score']) ?><div style="margin-top:8px"><a class="btn sm" href="<?= url('compliance/requirement', ['id' => $q['id']]) ?>"><?= _t('إدارة الأدلة', 'Manage evidence') ?></a></div></div></div>
  <ul class="checks"><?php foreach ($r['checks'] as $c): ?><li class="<?= $c['pass'] ? 'pass' : 'fail' ?>"><span class="st"><?= $c['pass'] ? '✓' : '✗' ?></span><span style="flex:1"><?= h($c['label']) ?></span><b><?= h($c['value']) ?></b></li><?php endforeach; ?></ul>
</div>
<?php endforeach; ?>
