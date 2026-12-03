<?php
class UsersController extends Controller
{
    public function index(): void
    {
        require_perm('users.manage');
        $w = ['1=1']; $a = [];
        if ($q = trim((string) req('q', ''))) { $w[] = '(u.full_name_ar LIKE ? OR u.full_name_en LIKE ? OR u.username LIKE ? OR u.email LIKE ? OR u.employee_no LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%", "%$q%", "%$q%"); }
        if ($un = reqi('unit_id')) $w[] = 'u.unit_id IN (' . DB::in(Cache::unitSubtree($un)) . ')';
        if (req('inactive') === null) $w[] = 'u.is_active = 1';
        $rows = DB::all('SELECT u.* FROM users u WHERE ' . implode(' AND ', $w) . ' ORDER BY u.full_name_ar LIMIT 500', $a);
        $roles = [];
        foreach (DB::all('SELECT ur.user_id, r.name_ar, r.name_en, ur.scope_type, ur.scope_id FROM user_roles ur JOIN roles r ON r.id = ur.role_id') as $r) $roles[$r['user_id']][] = $r;
        $pm = []; foreach (DB::all('SELECT user_id, COUNT(DISTINCT project_id) n FROM project_members GROUP BY user_id') as $r) $pm[$r['user_id']] = $r['n'];
        $this->render('users/index', ['rows' => $rows, 'roles' => $roles, 'pm' => $pm, 'title' => _t('المستخدمون', 'Users')]);
    }

    public function form(): void
    {
        require_perm('users.manage');
        $u = reqi('id') ? DB::row('SELECT * FROM users WHERE id = ?', [reqi('id')]) : ['id' => 0, 'is_active' => 1, 'lang' => 'ar', 'must_change_password' => 1];
        $grants = $u['id'] ? DB::all('SELECT ur.*, r.name_ar, r.name_en FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$u['id']]) : [];
        $members = $u['id'] ? DB::all('SELECT m.*, r.name_ar rname, r.name_en rname_en, p.code, p.name_ar pname FROM project_members m JOIN roles r ON r.id = m.role_id JOIN projects p ON p.id = m.project_id WHERE m.user_id = ? ORDER BY p.code', [$u['id']]) : [];
        $this->render('users/form', ['u' => $u, 'grants' => $grants, 'members' => $members, 'title' => _t('مستخدم', 'User')]);
    }

    public function save(): void
    {
        require_perm('users.manage');
        $id = reqi('id');
        $d = $this->fields(['username', 'email', 'full_name_ar', 'full_name_en', 'job_title', 'employee_no', 'phone', 'unit_id', 'manager_id', 'lang']);
        if (!$d['username'] || !$d['full_name_ar'] || !preg_match('/^[A-Za-z0-9._@-]{3,100}$/', $d['username'])) { flash('error', _t('اسم المستخدم (أحرف لاتينية وأرقام) والاسم مطلوبان', 'Valid username and name required')); back(); }
        if (DB::val('SELECT COUNT(*) FROM users WHERE username = ? AND id <> ?', [$d['username'], $id])) { flash('error', _t('اسم المستخدم مستخدم مسبقًا', 'Username taken')); back(); }
        if ($d['email'] && !filter_var($d['email'], FILTER_VALIDATE_EMAIL)) { flash('error', _t('بريد غير صالح', 'Invalid email')); back(); }
        if ($id && (int) $d['manager_id'] === $id) $d['manager_id'] = null;
        $d['lang'] = $d['lang'] === 'en' ? 'en' : 'ar';
        $d['is_active'] = post('is_active') ? 1 : 0;
        $d['is_external'] = post('is_external') ? 1 : 0;
        $d['must_change_password'] = post('must_change_password') ? 1 : 0;
        if ($id === uid()) $d['is_active'] = 1;
        $pw = (string) post('password');
        if ($pw !== '') {
            if ($err = Auth::validatePassword($pw)) { flash('error', $err); back(); }
            $d['password_hash'] = password_hash($pw, PASSWORD_DEFAULT);
            $d['failed_attempts'] = 0; $d['locked_until'] = null;
        } elseif (!$id) { flash('error', _t('كلمة المرور مطلوبة للمستخدم الجديد', 'Password required')); back(); }
        if ($id) { DB::update('users', $d + ['updated_at' => DB::now()], 'id = ?', [$id]); }
        else { $id = DB::insert('users', $d + ['created_at' => DB::now(), 'updated_at' => DB::now()]); }
        Audit::log($pw !== '' ? 'user.save+password' : 'user.save', 'user', $id, array_diff_key($d, ['password_hash' => 1]));
        Cache::reset();
        flash('success', _t('تم حفظ المستخدم', 'User saved'));
        redirect('users/form', ['id' => $id]);
    }

    /** Assign / revoke a scoped organisational role */
    public function grant(): void
    {
        require_perm('roles.manage');
        $uid = reqi('id');
        if (post('revoke')) {
            $g = DB::row('SELECT * FROM user_roles WHERE id = ? AND user_id = ?', [(int) post('revoke'), $uid]);
            if ($g) {
                if ($uid === uid() && DB::val('SELECT code FROM roles WHERE id = ?', [$g['role_id']]) === 'sysadmin') { flash('error', _t('لا يمكنك إزالة دور مدير النظام عن نفسك', 'You cannot remove your own admin role')); back(); }
                DB::delete('user_roles', 'id = ?', [$g['id']]);
                Audit::log('perm.revoke', 'user', $uid, $g);
            }
        } else {
            $rid = (int) post('role_id'); $st = (string) post('scope_type');
            if (!in_array($st, ['system', 'unit', 'portfolio', 'program'], true) || !$rid) back();
            $sid = $st === 'system' ? null : ((int) post('scope_id_' . $st) ?: null);
            if ($st !== 'system' && !$sid) { flash('error', _t('حدد نطاق الصلاحية', 'Select the scope')); back(); }
            if (!DB::val('SELECT COUNT(*) FROM user_roles WHERE user_id = ? AND role_id = ? AND scope_type = ? AND COALESCE(scope_id,0) = ?', [$uid, $rid, $st, (int) $sid])) {
                $gid = DB::insert('user_roles', ['user_id' => $uid, 'role_id' => $rid, 'scope_type' => $st, 'scope_id' => $sid, 'created_by' => uid(), 'created_at' => DB::now()]);
                Audit::log('perm.grant', 'user', $uid, ['role' => $rid, 'scope' => $st, 'scope_id' => $sid, 'grant' => $gid]);
            }
        }
        flash('success', _t('تم تحديث الصلاحيات', 'Permissions updated'));
        redirect('users/form', ['id' => $uid]);
    }

    /** CSV import: username,full_name_ar,full_name_en,email,employee_no,job_title,unit_code,manager_username,password */
    public function import(): void
    {
        require_perm('users.manage');
        if (is_post() && !empty($_FILES['file']['tmp_name'])) {
            $fh = fopen($_FILES['file']['tmp_name'], 'r');
            $head = fgetcsv($fh); if ($head) $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
            $idx = array_flip(array_map('trim', (array) $head));
            $g = fn($r, $k) => isset($idx[$k]) ? trim((string) ($r[$idx[$k]] ?? '')) : '';
            $n = 0; $skip = 0; $mgr = [];
            while (($r = fgetcsv($fh)) !== false) {
                $un = $g($r, 'username'); $name = $g($r, 'full_name_ar');
                if (!preg_match('/^[A-Za-z0-9._@-]{3,100}$/', $un) || !$name) { $skip++; continue; }
                $unit = $g($r, 'unit_code') ? DB::val('SELECT id FROM org_units WHERE code = ?', [$g($r, 'unit_code')]) : null;
                $row = ['full_name_ar' => $name, 'full_name_en' => $g($r, 'full_name_en') ?: null, 'email' => $g($r, 'email') ?: null, 'employee_no' => $g($r, 'employee_no') ?: null, 'job_title' => $g($r, 'job_title') ?: null, 'unit_id' => $unit ?: null, 'is_active' => 1, 'updated_at' => DB::now()];
                $ex = DB::val('SELECT id FROM users WHERE username = ?', [$un]);
                if ($ex) DB::update('users', $row, 'id = ?', [$ex]);
                else {
                    $pw = $g($r, 'password') ?: bin2hex(random_bytes(8)) . 'A1';
                    DB::insert('users', $row + ['username' => $un, 'password_hash' => password_hash($pw, PASSWORD_DEFAULT), 'must_change_password' => 1, 'lang' => 'ar', 'created_at' => DB::now()]);
                }
                if ($g($r, 'manager_username')) $mgr[$un] = $g($r, 'manager_username');
                $n++;
            }
            foreach ($mgr as $u => $m) { $mid = DB::val('SELECT id FROM users WHERE username = ?', [$m]); if ($mid) DB::update('users', ['manager_id' => $mid], 'username = ?', [$u]); }
            Audit::log('users.import', 'user', null, ['count' => $n, 'skipped' => $skip]);
            flash('success', _t("تم استيراد/تحديث $n مستخدم، وتخطي $skip", "$n users imported/updated, $skip skipped"));
            redirect('users/index');
        }
        $this->render('users/import', ['title' => _t('استيراد الموظفين', 'Import employees')]);
    }
}
