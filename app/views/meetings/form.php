<?php if ($p) include APP . '/views/partials/project_header.php'; ?>
<div class="ph"><h1><?= $m['id'] ? _t('تعديل اجتماع', 'Edit meeting') : _t('اجتماع جديد', 'New meeting') ?></h1></div>
<div class="card"><div class="card-b"><form method="post" action="<?= url('meetings/save') ?>"><?= csrf_field() ?><input type="hidden" name="id" value="<?= (int) $m['id'] ?>"><input type="hidden" name="project_id" value="<?= (int) $m['project_id'] ?>">
<div class="form-grid">
  <div class="fg full"><label><?= _t('عنوان الاجتماع', 'Title') ?> <span class="req">*</span></label><input type="text" name="title" value="<?= h($m['title'] ?? '') ?>" required></div>
  <div class="fg"><label><?= _t('النوع', 'Type') ?></label><select name="meeting_type"><?= select_options(enum_options('meeting_type'), $m['meeting_type'], false) ?></select></div>
  <div class="fg"><label><?= _t('الموعد', 'Date & time') ?></label><input type="datetime-local" name="meeting_date" value="<?= h(str_replace(' ', 'T', substr((string) $m['meeting_date'], 0, 16))) ?>" required></div>
  <div class="fg"><label><?= _t('المكان / الرابط', 'Location / link') ?></label><input type="text" name="location" value="<?= h($m['location'] ?? '') ?>"></div>
  <div class="fg"><label><?= _t('الحالة', 'Status') ?></label><select name="status"><?= select_options(enum_options('meeting_status'), $m['status'], false) ?></select></div>
  <div class="fg"><label><?= _t('المدعوون', 'Invitees') ?></label><select name="attendees[]" multiple><?= select_options(users_options(), $att, false) ?></select></div>
  <div class="fg"><label><?= _t('الحاضرون فعليًا', 'Actually attended') ?></label><select name="attended[]" multiple><?= select_options(users_options(), $m['id'] ? DB::col('SELECT user_id FROM meeting_attendees WHERE meeting_id = ? AND attended = 1', [$m['id']]) : [], false) ?></select></div>
  <div class="fg full"><label><?= _t('جدول الأعمال', 'Agenda') ?></label><textarea name="agenda"><?= h($m['agenda'] ?? '') ?></textarea></div>
  <div class="fg full"><label><?= _t('محضر الاجتماع', 'Minutes') ?></label><textarea name="minutes" rows="6"><?= h($m['minutes'] ?? '') ?></textarea></div>
</div>
<div class="form-actions"><button class="btn primary"><?= _t('حفظ', 'Save') ?></button></div></form></div></div>
