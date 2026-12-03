<?php
$num = substr($req['code'], -1);
$firstP = DB::val("SELECT id FROM projects WHERE is_demo = 0 ORDER BY id LIMIT 1") ?: DB::val('SELECT id FROM projects ORDER BY id LIMIT 1');
$firstD = $firstP ? DB::val('SELECT id FROM deliverables WHERE project_id = ? AND status <> \'not_started\' ORDER BY id LIMIT 1', [$firstP]) : null;
$sources = [
  '1' => [[_t('شاشة بوابة طلب المشاريع', 'Request portal screen'), 'index.php?r=requests/index'], [_t('شاشة الخطة و Gantt', 'Plan & Gantt screen'), $firstP ? 'index.php?r=projects/plan&id=' . $firstP : ''], [_t('شاشة المتابعة (Kanban المهام)', 'Monitoring (task Kanban)'), $firstP ? 'index.php?r=tasks/board&view=kanban&project_id=' . $firstP : ''], [_t('شاشة التقارير', 'Reports screen'), 'index.php?r=reports/index'], [_t('شاشة التسليمات وقبول المخرجات', 'Deliverable hand-over screen'), $firstD ? 'index.php?r=deliverables/view&id=' . $firstD : '']],
  '2' => [[_t('صفحة عمليات الربط والتكامل', 'Integration operations page'), 'index.php?r=integrations/evidence'], [_t('مركز التكامل وسجل العمليات', 'Integration center & logs'), 'index.php?r=integrations/index']],
  '3' => [[_t('مصفوفة الأدوار والصلاحيات', 'Roles & permissions matrix'), 'index.php?r=roles/matrix'], [_t('صلاحيات فريق مشروع (فعلية)', 'Project team effective permissions'), $firstP ? 'index.php?r=projects/team&perms=1&id=' . $firstP : ''], [_t('إسناد الأدوار حسب الإدارات والنطاقات', 'Role assignments by unit & scope'), 'index.php?r=roles/assignments']],
  '4' => [[_t('سجل التقارير الدورية', 'Periodic reports register'), 'index.php?r=reports/index&type=milestones'], [_t('إصدار تقرير مراقبة المعالم والمخرجات', 'Issue milestones & deliverables report'), 'index.php?r=reports/create&type=milestones']],
][$num] ?? [];
$canM = can('compliance.manage');
?>
<div class="ph"><div><div class="crumbs"><a href="<?= url('compliance/index') ?>"><?= _t('مركز الامتثال', 'Compliance center') ?></a></div><h1><?= _t('المتطلب', 'Requirement') ?> <?= h($req['code']) ?> <?= badge('compliance_status', $req['status']) ?></h1><div class="sub"><?= h($req['title']) ?></div></div></div>
<div class="grid g21"><div>
  <div class="card"><div class="card-h"><h3><?= _t('التقييم الآلي', 'Automatic assessment') ?></h3><span class="badge b-teal"><?= $res['score'] ?>%</span></div><div class="card-b"><ul class="checks"><?php foreach ($res['checks'] as $c): ?><li class="<?= $c['pass'] ? 'pass' : 'fail' ?>"><span class="st"><?= $c['pass'] ? '✓' : '✗' ?></span><span style="flex:1"><?= h($c['label']) ?></span><b><?= h($c['value']) ?></b></li><?php endforeach; ?></ul></div></div>
  <div class="card"><div class="card-h"><h3><?= _t('مستندات الإثبات', 'Evidence documents') ?></h3><small class="muted"><?= h($req['evidence_needed']) ?></small></div><div class="card-b p0 tbl-wrap"><table class="tbl">
    <thead><tr><th><?= _t('الدليل', 'Evidence') ?></th><th><?= _t('النوع', 'Type') ?></th><th><?= _t('أضافه', 'By') ?></th><th><?= _t('المراجعة', 'Review') ?></th><th></th></tr></thead>
    <?php foreach ($ev as $e): ?><tr><td><b><?= h($e['title']) ?></b><?= $e['is_demo'] ? ' <span class="badge b-amber">' . _t('بيانات افتراضية – لا يُحتسب', 'Demo – not counted') . '</span>' : '' ?><br>
      <?php if ($e['evidence_type'] === 'file'): ?><a href="<?= url('compliance/file', ['eid' => $e['id']]) ?>" target="_blank"><?= icon('file') ?> <?= h($e['original_name']) ?></a><?php elseif ($e['evidence_type'] === 'report'): ?><a href="<?= url('reports/view', ['id' => $e['report_id']]) ?>"><?= icon('file') ?> <?= _t('تقرير', 'Report') ?> #<?= (int) $e['report_id'] ?></a><?php else: ?><a href="<?= h($e['source_route']) ?>"><?= icon('link') ?> <?= h($e['source_route']) ?></a><?php endif; ?>
      <?php if ($e['notes']): ?><br><small class="muted"><?= h($e['notes']) ?></small><?php endif; ?></td>
      <td><?= st('evidence_type', $e['evidence_type']) ?></td><td><small><?= h(user_name((int) $e['created_by'])) ?><br><?= fmt_dt($e['created_at']) ?></small></td><td><?= badge('review_status', $e['review_status']) ?><?= $e['reviewed_by'] ? '<br><small>' . h(user_name((int) $e['reviewed_by'])) . '</small>' : '' ?></td>
      <td class="actions"><?php if ($canM): ?><form method="post" action="<?= url('compliance/review', ['eid' => $e['id']]) ?>" class="inline"><?= csrf_field() ?><?php if (!$e['is_demo']): ?><button class="btn sm success" name="review_status" value="approved"><?= _t('اعتماد', 'Approve') ?></button><?php endif; ?><button class="btn sm" name="review_status" value="rejected"><?= _t('رفض', 'Reject') ?></button><button class="btn sm danger" name="delete" value="1" onclick="return confirm('?')"><?= icon('trash') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
    <?php if (!$ev): ?><tr><td colspan="5" class="empty"><?= _t('لا توجد أدلة بعد', 'No evidence yet') ?></td></tr><?php endif; ?></table></div></div>
  <?php if ($canM): ?><div class="card"><div class="card-h"><h3><?= _t('إضافة دليل', 'Add evidence') ?></h3></div><div class="card-b"><form method="post" action="<?= url('compliance/evidence', ['id' => $req['id']]) ?>" enctype="multipart/form-data"><?= csrf_field() ?><div class="form-grid">
    <div class="fg"><label><?= _t('نوع الدليل', 'Evidence type') ?></label><select name="evidence_type" id="evt"><?= select_options(enum_options('evidence_type'), 'file', false) ?></select></div>
    <div class="fg"><label><?= _t('العنوان', 'Title') ?></label><input type="text" name="title" placeholder="<?= h(_t('مثال: لقطة شاشة التخطيط – ديسمبر 2026', 'e.g. Planning screenshot – Dec 2026')) ?>"></div>
    <div class="fg"><label><?= _t('ملف (لقطة شاشة / PDF)', 'File (screenshot / PDF)') ?></label><input type="file" name="file"></div>
    <div class="fg"><label><?= _t('أو تقرير صادر من النظام', 'or a system report') ?></label><select name="report_id"><?php $o = []; foreach ($reports as $r) $o[$r['id']] = '#' . $r['id'] . ' ' . $r['title'] . ($r['is_demo'] ? ' [' . _t('افتراضي', 'demo') . ']' : '') . ' – ' . st('report_status', $r['status']); echo select_options($o, null); ?></select></div>
    <div class="fg full"><label><?= _t('أو رابط صفحة في النظام', 'or a system page link') ?></label><input type="text" name="source_route" placeholder="index.php?r=roles/matrix" dir="ltr"></div>
    <div class="fg full"><label><?= _t('ملاحظات', 'Notes') ?></label><input type="text" name="notes"></div>
  </div><div class="form-actions"><button class="btn primary"><?= _t('إضافة', 'Add') ?></button></div></form></div></div><?php endif; ?>
</div><div>
  <div class="card"><div class="card-h"><h3><?= _t('المسؤولية والحالة', 'Ownership & status') ?></h3></div><div class="card-b">
    <?php if ($canM): ?><form method="post" action="<?= url('compliance/update', ['id' => $req['id']]) ?>"><?= csrf_field() ?>
      <div class="fg mb"><label><?= _t('المسؤول عن المتطلب', 'Requirement owner') ?></label><select name="owner_id"><?= select_options(users_options(), $req['owner_id']) ?></select></div>
      <div class="fg mb"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('compliance_status'), $req['status'], false) ?></select><div class="help"><?= _t('المقترح آليًا', 'Suggested') ?>: <?= st('compliance_status', $res['suggested']) ?></div></div>
      <div class="fg mb"><label><?= _t('ملاحظات', 'Notes') ?></label><textarea name="notes"><?= h($req['notes']) ?></textarea></div>
      <button class="btn primary"><?= _t('حفظ', 'Save') ?></button></form>
    <?php else: ?><dl class="dl"><dt><?= _t('المسؤول', 'Owner') ?></dt><dd><?= h(user_name((int) $req['owner_id'])) ?></dd><dt><?= _t('ملاحظات', 'Notes') ?></dt><dd><?= h($req['notes'] ?: '—') ?></dd></dl><?php endif; ?>
  </div></div>
  <div class="card"><div class="card-h"><h3><?= _t('مصادر الأدلة المقترحة', 'Suggested evidence sources') ?></h3></div><div class="card-b"><p class="muted" style="font-size:12.5px"><?= _t('افتح الشاشة، التقط صورة حديثة لها أو اطبعها PDF، ثم ارفعها كدليل.', 'Open the screen, capture or print it, then upload as evidence.') ?></p>
    <ul class="checks"><?php foreach ($sources as [$l, $u]): if (!$u) continue; ?><li><span class="st"><?= icon('link') ?></span><a href="<?= h($u) ?>" target="_blank"><?= h($l) ?></a></li><?php endforeach; ?></ul></div></div>
</div></div>
