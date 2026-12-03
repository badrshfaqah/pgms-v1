<?php
class RolesController extends Controller
{
    public function index(): void
    {
        require_perm('roles.manage');
        $roles = DB::all('SELECT r.*, (SELECT COUNT(*) FROM role_permissions p WHERE p.role_id = r.id) perms, (SELECT COUNT(*) FROM user_roles u WHERE u.role_id = r.id) grants, (SELECT COUNT(*) FROM project_members m WHERE m.role_id = r.id) members FROM roles r ORDER BY r.scope_level DESC, r.id');
        $this->render('roles/index', ['roles' => $roles, 'title' => _t('الأدوار والصلاحيات', 'Roles & permissions')]);
    }

    public function form(): void
    {
        require_perm('roles.manage');
        $r = reqi('id') ? DB::row('SELECT * FROM roles WHERE id = ?', [reqi('id')]) : ['id' => 0, 'scope_level' => 'project', 'is_system' => 0, 'code' => ''];
        $perms = $r['id'] ? DB::col('SELECT perm FROM role_permissions WHERE role_id = ?', [$r['id']]) : [];
        $this->render('roles/form', ['r' => $r, 'perms' => $perms, 'title' => _t('دور', 'Role')]);
    }

    public function save(): void
    {
        require_perm('roles.manage');
        $id = reqi('id');
        $old = $id ? DB::row('SELECT * FROM roles WHERE id = ?', [$id]) : null;
        $d = $this->fields(['code', 'name_ar', 'name_en', 'description', 'scope_level']);
        if (!$d['name_ar']) { flash('error', _t('الاسم مطلوب', 'Name required')); back(); }
        $d['scope_level'] = $d['scope_level'] === 'project' ? 'project' : 'system';
        if ($old && $old['is_system']) $d['code'] = $old['code'];
        elseif (!$d['code'] || !preg_match('/^[a-z0-9_]+$/', $d['code'])) $d['code'] = 'role_' . substr(bin2hex(random_bytes(4)), 0, 8);
        if (DB::val('SELECT COUNT(*) FROM roles WHERE code = ? AND id <> ?', [$d['code'], $id])) { flash('error', _t('الرمز مستخدم', 'Code exists')); back(); }
        if ($old) DB::update('roles', $d, 'id = ?', [$id]); else $id = DB::insert('roles', $d + ['is_system' => 0, 'sort' => 50]);
        if (($old['code'] ?? '') !== 'sysadmin') {
            $before = DB::col('SELECT perm FROM role_permissions WHERE role_id = ?', [$id]);
            $new = array_values(array_intersect((array) ($_POST['perms'] ?? []), Perm::allCodes()));
            DB::delete('role_permissions', 'role_id = ?', [$id]);
            foreach ($new as $p) DB::insert('role_permissions', ['role_id' => $id, 'perm' => $p]);
            Audit::log('role.permissions', 'role', $id, ['added' => array_values(array_diff($new, $before)), 'removed' => array_values(array_diff($before, $new))]);
        }
        Audit::log('role.save', 'role', $id, $d);
        flash('success', _t('تم حفظ الدور وصلاحياته', 'Role saved'));
        redirect('roles/index');
    }

    public function delete(): void
    {
        require_perm('roles.manage');
        $r = DB::row('SELECT * FROM roles WHERE id = ?', [reqi('id')]);
        if (!$r || $r['code'] === 'sysadmin' || DB::val('SELECT COUNT(*) FROM user_roles WHERE role_id = ?', [$r['id']]) || DB::val('SELECT COUNT(*) FROM project_members WHERE role_id = ?', [$r['id']])) { flash('error', _t('لا يمكن حذف دور مُسند لمستخدمين', 'Role in use')); back(); }
        DB::delete('role_permissions', 'role_id = ?', [$r['id']]);
        DB::delete('roles', 'id = ?', [$r['id']]);
        Audit::log('role.delete', 'role', $r['id'], ['code' => $r['code']]);
        redirect('roles/index');
    }

    public static function matrixData(): array
    {
        $roles = DB::all('SELECT * FROM roles ORDER BY scope_level DESC, id');
        $map = [];
        foreach (DB::all('SELECT role_id, perm FROM role_permissions') as $x) $map[$x['role_id']][$x['perm']] = true;
        foreach ($roles as $r) if ($r['code'] === 'sysadmin') $map[$r['id']] = array_fill_keys(Perm::allCodes(), true);
        return ['roles' => $roles, 'map' => $map, 'title' => _t('مصفوفة الأدوار والصلاحيات', 'Roles & permissions matrix')];
    }

    /** Printable roles × permissions matrix (evidence for 5.11.2-3) */
    public function matrix(): void
    {
        if (!can('roles.manage') && !can('compliance.view')) require_perm('roles.manage');
        View::render('roles/matrix', self::matrixData(), req('print') ? 'print' : 'main');
    }

    /** Who has which role on which scope (evidence for 5.11.2-3) */
    public function assignments(): void
    {
        if (!can('roles.manage') && !can('compliance.view')) require_perm('roles.manage');
        $grants = DB::all('SELECT ur.*, r.name_ar, r.name_en, u.full_name_ar, u.full_name_en, u.unit_id FROM user_roles ur JOIN roles r ON r.id = ur.role_id JOIN users u ON u.id = ur.user_id WHERE u.is_active = 1 ORDER BY ur.scope_type, ur.scope_id, r.id');
        $members = DB::all("SELECT p.code, p.name_ar pname, p.owner_unit_id, r.name_ar, r.name_en, m.user_id, u.unit_id FROM project_members m JOIN projects p ON p.id = m.project_id JOIN roles r ON r.id = m.role_id JOIN users u ON u.id = m.user_id WHERE p.status NOT IN ('closed','cancelled') ORDER BY p.code, r.id");
        View::render('roles/assignments', ['grants' => $grants, 'members' => $members, 'title' => _t('إسناد الأدوار حسب الإدارات والمشاريع', 'Role assignments by unit & project')], req('print') ? 'print' : 'main');
    }
}
