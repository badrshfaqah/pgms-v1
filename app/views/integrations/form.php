<div class="ph"><h1><?= $i['id'] ? _t('تعديل تكامل', 'Edit integration') : _t('تكامل جديد', 'New integration') ?></h1></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('integrations/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $i['id'] ?>">
<div class="form-grid">
  <div class="fg"><label><?= _t('الاسم', 'Name') ?> <span class="req">*</span></label><input type="text" name="name" value="<?= h($i['name'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('نوع النظام', 'System type') ?></label><select name="system_type"><?= select_options(enum_options('system_type'), $i['system_type'], false) ?></select></div>
  <div class="fg"><label><?= _t('الاتجاه', 'Direction') ?></label><select name="direction"><?= select_options(enum_options('direction'), $i['direction'], false) ?></select></div>
  <div class="fg"><label><?= _t('الوضع', 'Mode') ?></label><select name="mode"><?= select_options(enum_options('int_mode'), $i['mode'], false) ?></select><div class="help"><?= _t('العمليات في الوضع التجريبي لا تُحتسب كدليل امتثال.', 'Test-mode operations never count as evidence.') ?></div></div>
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('int_status'), $i['status'], false) ?></select></div>
  <div class="fg"><label><?= _t('عنوان النظام الخارجي (للإرسال)', 'Endpoint URL (outbound)') ?></label><input type="url" name="endpoint_url" value="<?= h($i['endpoint_url'] ?? '') ?>" dir="ltr"></div>
  <div class="fg"><label><?= _t('طريقة المصادقة', 'Auth type') ?></label><select name="auth_type"><?= select_options(['none' => 'None', 'bearer' => 'Bearer token', 'basic' => 'Basic', 'apikey' => 'API key header'], $i['auth_type'], false) ?></select></div>
  <div class="fg"><label><?= _t('الرمز / المفتاح', 'Token / key') ?></label><input type="password" name="cred_token" placeholder="<?= !empty($cred['token']) ? '••••••• ' . _t('(محفوظ)', '(saved)') : '' ?>" dir="ltr" autocomplete="off"></div>
  <div class="fg"><label><?= _t('اسم المستخدم', 'Username') ?></label><input type="text" name="cred_username" value="<?= h($cred['username'] ?? '') ?>" dir="ltr" autocomplete="off"></div>
  <div class="fg"><label><?= _t('كلمة المرور', 'Password') ?></label><input type="password" name="cred_password" placeholder="<?= !empty($cred['password']) ? '••••••• ' . _t('(محفوظة)', '(saved)') : '' ?>" dir="ltr" autocomplete="new-password"></div>
  <div class="fg"><label><?= _t('اسم ترويسة المفتاح', 'API key header') ?></label><input type="text" name="cred_header" value="<?= h($cred['header'] ?? 'X-API-Key') ?>" dir="ltr"></div>
  <div class="fg full"><label><?= _t('خريطة الحقول (JSON)', 'Field mapping (JSON)') ?></label><textarea name="mapping" dir="ltr" placeholder='{"project_code":"ProjectID","amount":"Amount"}'><?= h($i['mapping'] ?? '') ?></textarea></div>
  <div class="fg full"><label><?= _t('ملاحظات', 'Notes') ?></label><textarea name="notes"><?= h($i['notes'] ?? '') ?></textarea></div>
</div><div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button><span class="muted" style="font-size:12px"><?= _t('بيانات الاعتماد تُخزّن مشفّرة (AES-256).', 'Credentials are stored encrypted (AES-256).') ?></span></div></form></div></div>
