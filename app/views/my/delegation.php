<div class="ph"><div><h1><?= _t('التفويض', 'Delegation') ?></h1><div class="sub"><?= _t('فوّض صلاحياتك واعتماداتك لزميل خلال فترة غيابك. تُسجل جميع القرارات المتخذة بالتفويض باسم المفوَّض إليه.', 'Delegate your approvals while you are away. Actions are logged under the delegate.') ?></div></div></div>
<div class="grid g12">
<div class="card"><div class="card-h"><h3><?= _t('تفويض جديد', 'New delegation') ?></h3></div><div class="card-b">
  <form method="post"><?= csrf_field() ?>
    <div class="fg mb"><label><?= _t('المفوَّض إليه', 'Delegate') ?></label><select name="delegate_id" required><?= select_options(array_diff_key(users_options(), [uid() => 1]), null) ?></select></div>
    <div class="fg mb"><label><?= _t('من', 'From') ?></label><input type="date" name="date_from" value="<?= date('Y-m-d') ?>" required></div>
    <div class="fg mb"><label><?= _t('إلى', 'To') ?></label><input type="date" name="date_to" required></div>
    <div class="fg mb"><label><?= _t('السبب', 'Reason') ?></label><input type="text" name="reason"></div>
    <button class="btn primary"><?= _t('حفظ', 'Save') ?></button>
  </form>
</div></div>
<div class="card"><div class="card-h"><h3><?= _t('التفويضات', 'Delegations') ?></h3></div><div class="card-b p0"><table class="tbl">
  <thead><tr><th><?= _t('المفوِّض', 'From user') ?></th><th><?= _t('المفوَّض إليه', 'Delegate') ?></th><th><?= _t('الفترة', 'Period') ?></th><th><?= _t('السبب', 'Reason') ?></th><th></th></tr></thead>
  <?php foreach ($rows as $r): $active = $r['is_active'] && $r['date_to'] >= date('Y-m-d'); ?><tr><td><?= h(user_name((int) $r['user_id'])) ?></td><td><?= h(user_name((int) $r['delegate_id'])) ?></td><td><?= fmt_date($r['date_from']) ?> → <?= fmt_date($r['date_to']) ?></td><td><?= h($r['reason']) ?></td><td><?php if ($active && (int) $r['user_id'] === uid()): ?><form method="post" class="inline"><?= csrf_field() ?><input type="hidden" name="end" value="<?= $r['id'] ?>"><button class="btn sm danger"><?= _t('إنهاء', 'End') ?></button></form><?php else: ?><span class="badge <?= $active ? 'b-green' : 'b-gray' ?>"><?= $active ? _t('فعّال', 'Active') : _t('منتهٍ', 'Ended') ?></span><?php endif; ?></td></tr><?php endforeach; ?>
  <?php if (!$rows): ?><tr><td colspan="5" class="empty">—</td></tr><?php endif; ?>
</table></div></div>
</div>
