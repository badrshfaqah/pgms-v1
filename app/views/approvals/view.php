<?php $appr = $a; ?>
<div class="ph"><div><div class="crumbs"><a href="<?= url('approvals/index') ?>"><?= _t('الاعتمادات', 'Approvals') ?></a></div><h1><?= h($a['title']) ?></h1><div class="sub"><?= st('entity_type', $a['entity_type']) ?> · <?= badge('approval_status', $a['status']) ?></div></div>
<div class="ph-actions"><a class="btn" href="<?= $link ?>"><?= icon('eye') ?><?= _t('فتح العنصر', 'Open item') ?></a>
<?php if ($a['status'] === 'pending' && ((int) $a['submitted_by'] === uid() || can('approvals.override'))): ?><form method="post" action="<?= url('approvals/cancel', ['id' => $a['id']]) ?>" class="inline" data-confirm="<?= h(_t('سحب الطلب من مسار الاعتماد؟', 'Withdraw?')) ?>"><?= csrf_field() ?><button class="btn danger"><?= _t('سحب', 'Withdraw') ?></button></form><?php endif; ?></div></div>
<div class="grid g21"><div>
  <?php if ($summary): ?><div class="card"><div class="card-h"><h3><?= _t('ملخص العنصر', 'Item summary') ?></h3></div><div class="card-b"><dl class="dl"><?php foreach ($summary as $k => $v): ?><dt><?= h($k) ?></dt><dd><?= h($v ?: '—') ?></dd><?php endforeach; ?></dl></div></div><?php endif; ?>
  <?php if ($mine): ?>
  <div class="card" style="border-color:var(--brand)"><div class="card-h"><h3><?= icon('check') ?> <?= _t('قرارك', 'Your decision') ?> – <?= h($mine['step_name']) ?></h3><?= (int) $mine['approver_id'] !== uid() ? '<span class="badge b-purple">' . _t('بالتفويض عن', 'On behalf of') . ' ' . h(user_name((int) $mine['approver_id'])) . '</span>' : '' ?></div><div class="card-b">
    <form method="post" action="<?= url('approvals/act') ?>"><?= csrf_field() ?><input type="hidden" name="action_id" value="<?= $mine['id'] ?>">
      <div class="fg mb"><label><?= _t('الملاحظات (إلزامية عند الرفض أو الإعادة)', 'Comments (required to reject/return)') ?></label><textarea name="comment"></textarea></div>
      <button class="btn success" name="decision" value="approved"><?= icon('check') ?><?= _t('اعتماد', 'Approve') ?></button>
      <button class="btn" name="decision" value="returned"><?= _t('إعادة للتعديل', 'Return for revision') ?></button>
      <button class="btn danger" name="decision" value="rejected"><?= _t('رفض', 'Reject') ?></button>
    </form>
  </div></div>
  <?php endif; ?>
</div><div><?php include APP . '/views/partials/approval_box.php'; ?></div></div>
