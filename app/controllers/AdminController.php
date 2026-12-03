<?php
class AdminController extends Controller
{
    const KEYS = ['system_name_ar', 'system_name_en', 'org_name_ar', 'org_name_en', 'color_primary', 'color_secondary', 'color_sidebar', 'default_lang', 'base_url',
        'session_timeout_min', 'password_min_length', 'max_login_attempts', 'upload_max_mb', 'health_amber_gap', 'health_red_gap', 'stale_days', 'report_reminder_day', 'default_sla_days',
        'rollup_weight', 'mail_enabled', 'mail_from', 'cron_on_visit', 'hide_demo_banner', 'api_cors_origin'];

    public function settings(): void
    {
        require_perm('settings.manage');
        $s = []; foreach (self::KEYS as $k) $s[$k] = Settings::get($k, '');
        $cronKey = hash_hmac('sha256', 'cron', CONFIG['app_key']);
        $stats = ['demo' => (int) DB::val('SELECT COUNT(*) FROM projects WHERE is_demo = 1'), 'real' => (int) DB::val('SELECT COUNT(*) FROM projects WHERE is_demo = 0')];
        $this->render('admin/settings', ['s' => $s, 'cronKey' => $cronKey, 'stats' => $stats, 'title' => _t('الإعدادات والهوية البصرية', 'Settings & branding')]);
    }

    public function save(): void
    {
        require_perm('settings.manage');
        foreach (self::KEYS as $k) {
            if (!array_key_exists($k, $_POST)) { if (in_array($k, ['mail_enabled', 'cron_on_visit', 'hide_demo_banner'], true)) Settings::set($k, '0'); continue; }
            $v = trim((string) $_POST[$k]);
            if (str_starts_with($k, 'color_') && !preg_match('/^#[0-9a-fA-F]{3,8}$/', $v)) continue;
            if (in_array($k, ['session_timeout_min', 'password_min_length', 'max_login_attempts', 'upload_max_mb', 'health_amber_gap', 'health_red_gap', 'stale_days', 'report_reminder_day', 'default_sla_days'], true)) $v = (string) max(1, (int) $v);
            if ($k === 'password_min_length') $v = (string) max(8, (int) $v);
            Settings::set($k, $v);
        }
        foreach (['logo' => 'logo_file', 'favicon' => 'favicon'] as $f => $key) {
            if (!empty($_FILES[$f]['tmp_name'])) {
                try { [$stored] = Upload::store($_FILES[$f], 'branding', ['png', 'jpg', 'jpeg', 'gif', 'webp', 'ico']); Settings::set($key, $stored); }
                catch (RuntimeException $e) { flash('error', $e->getMessage()); }
            }
        }
        if (post('remove_logo')) Settings::set('logo_file', '');
        Audit::log('settings.update', 'settings', null);
        flash('success', _t('تم حفظ الإعدادات', 'Settings saved'));
        redirect('admin/settings');
    }

    public function purge(): void
    {
        require_perm('settings.manage');
        if (post('confirm') !== 'DELETE') { flash('error', _t('اكتب DELETE للتأكيد', 'Type DELETE to confirm')); back(); }
        $r = Seeder::purgeDemo();
        Audit::log('demo.purge', 'settings', null, $r);
        flash('success', _t('تم حذف البيانات الافتراضية', 'Demo data removed') . ' (' . $r['projects'] . ')');
        redirect('admin/settings');
    }

    public function cron(): void
    {
        require_perm('settings.manage');
        $s = Scheduler::run();
        Settings::set('cron_last_run', (string) time());
        flash('success', _t('تم تشغيل المهام المجدولة: ', 'Scheduler ran: ') . json_encode($s));
        redirect('admin/settings');
    }

    public function audit(): void
    {
        require_perm('audit.view');
        $w = ['1=1']; $a = [];
        if ($q = trim((string) req('q', ''))) { $w[] = '(action LIKE ? OR entity_type LIKE ? OR details LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); }
        if ($u = reqi('user_id')) { $w[] = 'user_id = ?'; $a[] = $u; }
        if ($f = req('from')) { $w[] = 'created_at >= ?'; $a[] = $f . ' 00:00:00'; }
        $total = (int) DB::val('SELECT COUNT(*) FROM audit_log WHERE ' . implode(' AND ', $w), $a);
        $pg = paginate($total, 100, reqi('page', 1));
        $rows = DB::all('SELECT * FROM audit_log WHERE ' . implode(' AND ', $w) . ' ORDER BY id DESC LIMIT ' . $pg['per'] . ' OFFSET ' . $pg['offset'], $a);
        $this->render('admin/audit', ['rows' => $rows, 'pg' => $pg, 'title' => _t('سجل التدقيق', 'Audit log')]);
    }
}
