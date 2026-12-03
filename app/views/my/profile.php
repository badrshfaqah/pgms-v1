<div class="ph"><h1><?= _t('ملفي الشخصي', 'My profile') ?></h1></div>
<div class="grid g2">
  <div class="card"><div class="card-h"><h3><?= _t('البيانات الشخصية', 'Personal data') ?></h3></div><div class="card-b">
    <form method="post"><?= csrf_field() ?>
      <div class="form-grid">
        <div class="fg"><label><?= _t('الاسم بالعربية', 'Name (AR)') ?></label><input type="text" name="full_name_ar" value="<?= h($u['full_name_ar']) ?>" required></div>
        <div class="fg"><label><?= _t('الاسم بالإنجليزية', 'Name (EN)') ?></label><input type="text" name="full_name_en" value="<?= h($u['full_name_en']) ?>"></div>
        <div class="fg"><label><?= _t('البريد', 'Email') ?></label><input type="email" name="email" value="<?= h($u['email']) ?>" dir="ltr"></div>
        <div class="fg"><label><?= _t('الجوال', 'Phone') ?></label><input type="text" name="phone" value="<?= h($u['phone']) ?>" dir="ltr"></div>
        <div class="fg"><label><?= _t('لغة الواجهة', 'Language') ?></label><select name="lang"><?= select_options(['ar' => 'العربية', 'en' => 'English'], $u['lang'], false) ?></select></div>
        <div class="fg"><label><?= _t('الإدارة', 'Unit') ?></label><div><?= h(unit_name($u['unit_id'])) ?></div></div>
        <div class="fg"><label><?= _t('المدير المباشر', 'Line manager') ?></label><div><?= h(user_name((int) $u['manager_id'])) ?></div></div>
        <div class="fg"><label><?= _t('المسمى الوظيفي', 'Job title') ?></label><div><?= h($u['job_title']) ?></div></div>
      </div>
      <div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button></div>
    </form>
  </div></div>
  <div>
    <div class="card"><div class="card-h"><h3><?= icon('shield') ?> <?= _t('أدواري على مستوى الجهة', 'My organisational roles') ?></h3></div><div class="card-b p0"><table class="tbl compact">
      <?php foreach ($roles as $r): ?><tr><td><?= h(ln($r)) ?></td><td><?= st('scope_type', $r['scope_type']) ?><?= $r['scope_type'] === 'unit' ? ': ' . h(unit_name($r['scope_id'])) : '' ?></td></tr><?php endforeach; ?>
      <?php if (!$roles): ?><tr><td class="muted"><?= _t('موظف (الصلاحيات الأساسية)', 'Employee (base permissions)') ?></td></tr><?php endif; ?>
    </table></div></div>
    <div class="card"><div class="card-h"><h3><?= icon('folder') ?> <?= _t('أدواري في المشاريع', 'My project roles') ?></h3></div><div class="card-b p0"><table class="tbl compact">
      <?php foreach ($members as $m): ?><tr><td><a href="<?= url('projects/view', ['id' => $m['project_id']]) ?>"><?= h($m['code']) ?> – <?= h(lang() === 'en' && $m['pname_en'] ? $m['pname_en'] : $m['pname']) ?></a></td><td><span class="badge b-blue"><?= h(ln($m)) ?></span></td></tr><?php endforeach; ?>
      <?php if (!$members): ?><tr><td class="muted">—</td></tr><?php endif; ?>
    </table></div></div>
  </div>
</div>
