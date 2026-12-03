<div class="ph"><h1><?= _t('تغيير كلمة المرور', 'Change password') ?></h1></div>
<div class="card" style="max-width:520px"><div class="card-b">
<form method="post"><?= csrf_field() ?>
  <div class="fg mb"><label><?= _t('كلمة المرور الحالية', 'Current password') ?></label><input type="password" name="current" required dir="ltr" autocomplete="current-password"></div>
  <div class="fg mb"><label><?= _t('كلمة المرور الجديدة', 'New password') ?></label><input type="password" name="new" required dir="ltr" autocomplete="new-password"><div class="help"><?= _t('لا تقل عن', 'At least') ?> <?= (int) setting('password_min_length', 10) ?> <?= _t('أحرف وتحتوي أحرفًا وأرقامًا', 'chars with letters and digits') ?></div></div>
  <div class="fg mb"><label><?= _t('تأكيد كلمة المرور', 'Confirm') ?></label><input type="password" name="confirm" required dir="ltr" autocomplete="new-password"></div>
  <button class="btn primary"><?= _t('تغيير', 'Change') ?></button>
</form></div></div>
