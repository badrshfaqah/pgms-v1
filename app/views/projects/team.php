<?php include APP . '/views/partials/project_header.php';
$pid = (int) $p['id']; $canM = can('members.manage', $pid);
$uniqueUsers = []; foreach ($members as $m) $uniqueUsers[$m['user_id']] = $m['user_id'];
$teamNames = array_column($teams, 'name', 'id');
?>
<div class="ph"><div><h1><?= _t('فريق المشروع والصلاحيات', 'Project team & permissions') ?></h1><div class="sub"><?= _t('لكل عضو دور خاص بهذا المشروع يحدد صلاحياته فيه، بشكل مستقل عن أدواره في المشاريع الأخرى.', 'Each member has a role specific to this project.') ?></div></div>
<div class="ph-actions"><a class="btn" href="<?= url('projects/team', ['id' => $pid, 'perms' => 1]) ?>#perms"><?= icon('shield') ?><?= _t('مصفوفة الصلاحيات الفعلية', 'Effective permissions matrix') ?></a><a class="btn" href="#" data-print><?= icon('print') ?><?= _t('طباعة', 'Print') ?></a></div></div>
<div class="grid g21">
  <div class="card"><div class="card-h"><h3><?= icon('users') ?> <?= _t('أعضاء الفريق', 'Members') ?> (<?= count($uniqueUsers) ?>)</h3></div><div class="card-b p0 tbl-wrap"><table class="tbl">
    <thead><tr><th><?= _t('العضو', 'Member') ?></th><th><?= _t('الإدارة التي ينتمي لها', 'Home unit') ?></th><th><?= _t('الدور في المشروع', 'Project role') ?></th><th><?= _t('فريق العمل', 'Team') ?></th><th class="num"><?= _t('التخصيص', 'Alloc.') ?></th><th></th></tr></thead>
    <?php foreach ($members as $m): ?><tr><td><b><?= h(user_name((int) $m['user_id'])) ?></b><br><small><?= h($m['job_title']) ?></small></td><td><small><?= h(unit_name($m['unit_id'])) ?></small></td><td><span class="badge b-blue"><?= h(lang() === 'en' && $m['rname_en'] ? $m['rname_en'] : $m['rname_ar']) ?></span></td><td><small><?= h($teamNames[$m['team_id']] ?? '—') ?></small></td><td class="num"><?= (int) $m['allocation'] ?>%</td>
    <td class="actions"><?php if ($canM && !in_array($m['rcode'], ['project_manager', 'project_sponsor', 'project_owner'], true)): ?><form method="post" action="<?= url('projects/member_save', ['id' => $pid]) ?>" class="inline" data-confirm="<?= h(_t('إزالة العضو من هذا الدور؟', 'Remove member?')) ?>"><?= csrf_field() ?><input type="hidden" name="remove" value="<?= $m['id'] ?>"><button class="btn sm danger"><?= icon('trash') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?>
  </table></div>
  <?php if ($canM): ?><div class="card-b" style="border-top:1px solid var(--line)"><form method="post" action="<?= url('projects/member_save', ['id' => $pid]) ?>" class="filters" style="margin:0"><?= csrf_field() ?>
    <div class="fg"><label><?= _t('الموظف', 'Employee') ?></label><select name="user_id" required><?= select_options(users_options(), null) ?></select></div>
    <div class="fg"><label><?= _t('الدور', 'Role') ?></label><select name="role_id" required><?php $o = []; foreach ($roles as $r) $o[$r['id']] = ln($r); echo select_options($o, null); ?></select></div>
    <div class="fg"><label><?= _t('الفريق', 'Team') ?></label><select name="team_id"><?= select_options($teamNames, null) ?></select></div>
    <div class="fg" style="max-width:90px"><label>%</label><input type="number" name="allocation" value="100" min="0" max="100"></div>
    <div class="fg"><label>&nbsp;</label><button class="btn primary"><?= icon('plus') ?><?= _t('إضافة', 'Add') ?></button></div>
  </form><div class="help"><?= _t('لتغيير مدير المشروع أو الراعي أو المالك استخدم شاشة تعديل المشروع.', 'Change PM/sponsor/owner from the project edit form.') ?></div></div><?php endif; ?>
  </div>
  <div>
    <div class="card"><div class="card-h"><h3><?= _t('فرق العمل', 'Work teams') ?></h3></div><div class="card-b">
      <table class="tbl compact mb"><?php foreach ($teams as $t): ?><tr><td><b><?= h($t['name']) ?></b><br><small><?= _t('القائد', 'Lead') ?>: <?= h(user_name((int) $t['lead_id'])) ?> · <?= h(unit_name($t['unit_id'])) ?></small></td><td><?php if ($canM): ?><form method="post" action="<?= url('projects/team_save', ['id' => $pid]) ?>" class="inline"><?= csrf_field() ?><input type="hidden" name="delete" value="<?= $t['id'] ?>"><button class="btn sm danger"><?= icon('trash') ?></button></form><?php endif; ?></td></tr><?php endforeach; ?></table>
      <?php if ($canM): ?><form method="post" action="<?= url('projects/team_save', ['id' => $pid]) ?>"><?= csrf_field() ?><div class="fg mb"><input type="text" name="name" placeholder="<?= h(_t('اسم الفريق', 'Team name')) ?>" required></div><div class="fg mb"><select name="lead_id"><?= select_options(users_options(), null, true, _t('قائد الفريق', 'Team lead')) ?></select></div><div class="fg mb"><select name="unit_id"><?= select_options(units_options(), null, true, _t('الإدارة', 'Unit')) ?></select></div><button class="btn"><?= _t('إضافة فريق', 'Add team') ?></button></form><?php endif; ?>
    </div></div>
    <div class="card"><div class="card-h"><h3><?= _t('عبء العمل', 'Workload') ?></h3></div><div class="card-b p0"><table class="tbl compact"><thead><tr><th><?= _t('العضو', 'Member') ?></th><th class="num"><?= _t('مفتوحة', 'Open') ?></th><th class="num"><?= _t('متأخرة', 'Late') ?></th><th class="num"><?= _t('ساعات', 'Hrs') ?></th></tr></thead>
      <?php foreach ($workload as $w): ?><tr><td><?= h(user_name((int) $w['assignee_id'])) ?></td><td class="num"><?= (int) $w['open'] ?></td><td class="num" style="<?= $w['late'] ? 'color:var(--red);font-weight:700' : '' ?>"><?= (int) $w['late'] ?></td><td class="num"><?= fmt_num($w['hrs']) ?></td></tr><?php endforeach; ?>
    </table></div></div>
  </div>
</div>
<div class="card"><div class="card-h"><h3><?= _t('مصفوفة توزيع المسؤوليات RACI', 'RACI matrix') ?></h3><small class="muted">R=<?= st('raci', 'R') ?> · A=<?= st('raci', 'A') ?> · C=<?= st('raci', 'C') ?> · I=<?= st('raci', 'I') ?></small></div><div class="card-b p0 tbl-wrap">
<?php if (!$items): ?><div class="empty"><?= _t('أضف معالم ومخرجات أولًا', 'Add milestones & deliverables first') ?></div><?php else: ?>
<form method="post" action="<?= url('projects/raci_save', ['id' => $pid]) ?>"><?= csrf_field() ?>
<table class="tbl compact"><thead><tr><th><?= _t('العنصر', 'Item') ?></th><?php foreach ($uniqueUsers as $u): ?><th style="text-align:center;font-size:11px"><?= h(user_name((int) $u)) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach ($items as $it): $k = $it['type'] . ':' . $it['id']; ?><tr><td><?= $it['type'] === 'milestone' ? '◆ <b>' . h($it['name']) . '</b>' : '&nbsp;&nbsp;▸ ' . h($it['name']) ?></td>
<?php foreach ($uniqueUsers as $u): $v = $raci[$k][$u] ?? ''; ?><td style="text-align:center"><?php if ($canM): ?><select name="raci[<?= h($k) ?>][<?= (int) $u ?>]" style="width:54px;padding:3px"><?= select_options(['R' => 'R', 'A' => 'A', 'C' => 'C', 'I' => 'I'], $v, true, '·') ?></select><?php else: ?><b><?= h($v) ?></b><?php endif; ?></td><?php endforeach; ?></tr><?php endforeach; ?>
</tbody></table><?php if ($canM): ?><div class="card-b"><button class="btn primary"><?= _t('حفظ المصفوفة', 'Save RACI') ?></button></div><?php endif; ?></form><?php endif; ?>
</div></div>
<?php if ($showPerms): ?>
<div class="card" id="perms"><div class="card-h"><h3><?= icon('shield') ?> <?= _t('الصلاحيات الفعلية لأعضاء الفريق على هذا المشروع', 'Effective permissions of team members on this project') ?></h3><small class="muted"><?= _t('محسوبة من الأدوار على مستوى المشروع والإدارات والنظام – تُستخدم كدليل إثبات للمتطلب 3', 'Computed from project, unit and system roles – evidence for requirement 3') ?> · <?= date('Y-m-d H:i') ?></small></div><div class="card-b p0 tbl-wrap">
<table class="tbl compact matrix"><thead><tr><th style="writing-mode:initial;transform:none;height:auto"><?= _t('الصلاحية', 'Permission') ?></th><?php foreach ($eff as $u => $x): ?><th><?= h(user_name((int) $u)) ?></th><?php endforeach; ?></tr></thead><tbody>
<?php foreach (Perm::catalog() as [$g, $perms]): ?><tr><td class="g" colspan="<?= count($eff) + 1 ?>"><?= h($g) ?></td></tr>
<?php foreach ($perms as $code => $lbl): if (str_starts_with($code, 'dashboard.') || in_array(explode('.', $code)[0], ['org', 'users', 'roles', 'settings', 'workflows', 'integrations'], true)) continue; ?><tr><td><?= h($lbl) ?></td><?php foreach ($eff as $u => $list): ?><td><?= in_array($code, $list, true) ? '<span class="ok">✓</span>' : '<span class="no">·</span>' ?></td><?php endforeach; ?></tr><?php endforeach; ?>
<?php endforeach; ?></tbody></table></div></div>
<?php endif; ?>
