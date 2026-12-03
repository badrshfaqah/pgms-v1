<?php
/**
 * Scoped RBAC.
 *  - A role is a set of permission codes.
 *  - user_roles grants a role on a scope: system | unit (subtree) | portfolio | program.
 *  - project_members grants a (project-level) role on one project.
 *  - Perm::can(perm, projectId) => true if any grant whose scope covers the project includes perm.
 */
class Perm
{
    private static ?array $grants = null;
    private static array $ctxCache = [];

    /** Permission catalog: group => [code => [ar, en]] */
    public static function catalog(): array
    {
        return [
            'dash' => [_t('لوحات القيادة', 'Dashboards'), [
                'dashboard.executive' => _t('لوحة الإدارة العليا', 'Executive dashboard'),
                'dashboard.pmo' => _t('لوحة مكتب إدارة المشاريع', 'PMO dashboard'),
                'dashboard.unit' => _t('لوحة القطاع / الإدارة', 'Sector / unit dashboard'),
                'dashboard.governance' => _t('لوحة الحوكمة والرقابة', 'Governance dashboard'),
            ]],
            'port' => [_t('المحافظ والبرامج والاستراتيجية', 'Portfolios, programs & strategy'), [
                'portfolios.view' => _t('عرض المحافظ والبرامج', 'View portfolios'),
                'portfolios.manage' => _t('إدارة المحافظ والبرامج', 'Manage portfolios'),
                'strategy.manage' => _t('إدارة الأهداف الاستراتيجية والمؤشرات', 'Manage strategy'),
            ]],
            'req' => [_t('طلبات المشاريع', 'Project requests'), [
                'requests.create' => _t('تقديم طلب مشروع', 'Submit request'),
                'requests.view' => _t('عرض جميع الطلبات في النطاق', 'View requests in scope'),
                'requests.review' => _t('تقييم الطلبات وتحويلها لمشاريع', 'Evaluate & convert requests'),
            ]],
            'proj' => [_t('المشاريع', 'Projects'), [
                'projects.view' => _t('الاطلاع على المشاريع', 'View projects'),
                'projects.create' => _t('إنشاء مشروع', 'Create project'),
                'projects.edit' => _t('تعديل بيانات المشروع والميثاق', 'Edit project & charter'),
                'projects.delete' => _t('حذف مشروع', 'Delete project'),
                'projects.close' => _t('طلب إغلاق المشروع', 'Request closure'),
                'members.manage' => _t('إدارة فريق المشروع وصلاحياته', 'Manage project team'),
                'plan.edit' => _t('تعديل الخطة (المعالم، المخرجات، المهام)', 'Edit plan'),
                'plan.baseline' => _t('اعتماد الخط الأساسي', 'Set baseline'),
                'tasks.update' => _t('تحديث المهام', 'Update tasks'),
                'deliverables.submit' => _t('تسليم المخرجات', 'Submit deliverables'),
                'status.update' => _t('تحديث حالة المشروع', 'Post status updates'),
            ]],
            'ctl' => [_t('المراقبة والتحكم', 'Monitoring & control'), [
                'risks.manage' => _t('إدارة المخاطر والمشكلات', 'Manage risks & issues'),
                'changes.create' => _t('تقديم طلبات التغيير', 'Raise change requests'),
                'finance.view' => _t('الاطلاع على البيانات المالية', 'View finance'),
                'finance.manage' => _t('إدارة البيانات المالية', 'Manage finance'),
                'meetings.manage' => _t('إدارة الاجتماعات والقرارات', 'Manage meetings'),
                'documents.view' => _t('الاطلاع على المستندات', 'View documents'),
                'documents.manage' => _t('رفع وإدارة المستندات', 'Manage documents'),
                'benefits.manage' => _t('إدارة المنافع والدروس المستفادة', 'Manage benefits & lessons'),
            ]],
            'rep' => [_t('التقارير', 'Reports'), [
                'reports.view' => _t('الاطلاع على التقارير', 'View reports'),
                'reports.generate' => _t('إصدار التقارير', 'Generate reports'),
                'reports.export' => _t('تصدير وطباعة التقارير', 'Export reports'),
            ]],
            'gov' => [_t('الحوكمة والامتثال', 'Governance & compliance'), [
                'approvals.override' => _t('متابعة جميع الاعتمادات وإلغاؤها', 'Oversee approvals'),
                'compliance.view' => _t('الاطلاع على مركز الامتثال', 'View compliance center'),
                'compliance.manage' => _t('إدارة الامتثال ومراجعة الأدلة', 'Manage compliance'),
                'audit.view' => _t('الاطلاع على سجل التدقيق', 'View audit log'),
            ]],
            'adm' => [_t('إدارة النظام', 'Administration'), [
                'org.manage' => _t('إدارة الهيكل التنظيمي', 'Manage org structure'),
                'users.manage' => _t('إدارة المستخدمين', 'Manage users'),
                'roles.manage' => _t('إدارة الأدوار والصلاحيات', 'Manage roles & permissions'),
                'settings.manage' => _t('الإعدادات والهوية والتصنيفات', 'Settings & lookups'),
                'workflows.manage' => _t('إدارة مسارات الاعتماد ودورات الحياة', 'Manage workflows'),
                'integrations.manage' => _t('إدارة التكاملات وواجهات API', 'Manage integrations'),
            ]],
        ];
    }

    public static function allCodes(): array
    {
        $c = [];
        foreach (self::catalog() as [$g, $perms]) { $c = array_merge($c, array_keys($perms)); }
        return $c;
    }

    public static function reset(): void { self::$grants = null; self::$ctxCache = []; }

    /** Load grants for current user: list of ['perms'=>set, 'scope'=>type, 'sid'=>id] */
    private static function grants(): array
    {
        if (self::$grants !== null) return self::$grants;
        $u = Auth::user();
        self::$grants = [];
        if (!$u) return self::$grants;
        $uid = (int) $u['id'];

        $permsByRole = [];
        foreach (DB::all('SELECT role_id, perm FROM role_permissions') as $r) { $permsByRole[$r['role_id']][$r['perm']] = true; }
        $codes = DB::map('SELECT id, code FROM roles');
        $roleIds = function ($rid) use ($permsByRole, $codes) {
            if (($codes[$rid]['code'] ?? '') === 'sysadmin') return array_fill_keys(self::allCodes(), true);
            return $permsByRole[$rid] ?? [];
        };

        // Active delegations: delegate inherits delegator's grants
        $users = [$uid];
        foreach (DB::col('SELECT user_id FROM delegations WHERE delegate_id = ? AND is_active = 1 AND date_from <= ? AND date_to >= ?', [$uid, DB::today(), DB::today()]) as $d) { $users[] = (int) $d; }
        $in = DB::in($users);

        foreach (DB::all("SELECT role_id, scope_type, scope_id FROM user_roles WHERE user_id IN ($in)") as $g) {
            self::$grants[] = ['perms' => $roleIds($g['role_id']), 'scope' => $g['scope_type'], 'sid' => (int) $g['scope_id']];
        }
        foreach (DB::all("SELECT role_id, project_id FROM project_members WHERE user_id IN ($in)") as $g) {
            self::$grants[] = ['perms' => $roleIds($g['role_id']), 'scope' => 'project', 'sid' => (int) $g['project_id']];
        }
        // Base permissions every authenticated employee has
        self::$grants[] = ['perms' => array_fill_keys(array_filter(explode(',', (string) Settings::get('base_permissions', 'requests.create'))), true), 'scope' => 'system', 'sid' => 0];
        return self::$grants;
    }

    private static function projectCtx(int $pid): ?array
    {
        if (!array_key_exists($pid, self::$ctxCache)) {
            $p = DB::row('SELECT p.id, p.owner_unit_id, p.program_id, p.portfolio_id, p.parent_id, pr.portfolio_id AS prog_portfolio FROM projects p LEFT JOIN programs pr ON pr.id = p.program_id WHERE p.id = ?', [$pid]);
            if ($p) {
                $p['units'] = array_map('intval', array_merge([(int) $p['owner_unit_id']], DB::col('SELECT unit_id FROM project_units WHERE project_id = ?', [$pid])));
            }
            self::$ctxCache[$pid] = $p;
        }
        return self::$ctxCache[$pid];
    }

    public static function covers(array $g, ?array $ctx): bool
    {
        if ($g['scope'] === 'system') return true;
        if (!$ctx) return false;
        switch ($g['scope']) {
            case 'project':
                return $g['sid'] === (int) $ctx['id'] || ($ctx['parent_id'] && $g['sid'] === (int) $ctx['parent_id']);
            case 'program':
                return $g['sid'] === (int) $ctx['program_id'];
            case 'portfolio':
                return $g['sid'] === (int) $ctx['portfolio_id'] || $g['sid'] === (int) $ctx['prog_portfolio'];
            case 'unit':
                return (bool) array_intersect(Cache::unitSubtree($g['sid']), $ctx['units']);
        }
        return false;
    }

    public static function can(string $perm, ?int $projectId = null): bool
    {
        $ctx = $projectId ? self::projectCtx($projectId) : null;
        foreach (self::grants() as $g) {
            if (empty($g['perms'][$perm])) continue;
            if ($projectId === null) return true; // has permission somewhere
            if (self::covers($g, $ctx)) return true;
        }
        return false;
    }

    /** true only when granted on system scope */
    public static function canGlobal(string $perm): bool
    {
        foreach (self::grants() as $g) { if ($g['scope'] === 'system' && !empty($g['perms'][$perm])) return true; }
        return false;
    }

    /** Project ids visible to current user for a given perm, or null = all */
    public static function projectIds(string $perm = 'projects.view'): ?array
    {
        if (self::canGlobal($perm)) return null;
        $ids = [];
        $uid = uid();
        foreach (self::grants() as $g) {
            if (empty($g['perms'][$perm])) continue;
            switch ($g['scope']) {
                case 'project':
                    $ids[] = $g['sid'];
                    $ids = array_merge($ids, DB::col('SELECT id FROM projects WHERE parent_id = ?', [$g['sid']]));
                    break;
                case 'program':
                    $ids = array_merge($ids, DB::col('SELECT id FROM projects WHERE program_id = ?', [$g['sid']]));
                    break;
                case 'portfolio':
                    $ids = array_merge($ids, DB::col('SELECT p.id FROM projects p LEFT JOIN programs pr ON pr.id = p.program_id WHERE p.portfolio_id = ? OR pr.portfolio_id = ?', [$g['sid'], $g['sid']]));
                    break;
                case 'unit':
                    $in = DB::in(Cache::unitSubtree($g['sid']));
                    $ids = array_merge($ids, DB::col("SELECT id FROM projects WHERE owner_unit_id IN ($in) UNION SELECT project_id FROM project_units WHERE unit_id IN ($in)"));
                    break;
            }
        }
        // Key people always see their projects
        $ids = array_merge($ids, DB::col('SELECT id FROM projects WHERE manager_id = ? OR sponsor_id = ? OR owner_id = ?', [$uid, $uid, $uid]));
        return array_values(array_unique(array_map('intval', $ids)));
    }

    /** SQL fragment restricting projects alias */
    public static function projectFilter(string $alias = 'p', string $perm = 'projects.view'): string
    {
        $ids = self::projectIds($perm);
        return $ids === null ? '1=1' : "$alias.id IN (" . DB::in($ids) . ')';
    }

    /** Effective permissions for a user on a project (for the permissions evidence screen) */
    public static function effectiveFor(int $userId, int $projectId): array
    {
        $saveG = self::$grants; $saveU = Auth::user();
        $u = DB::row('SELECT * FROM users WHERE id = ?', [$userId]);
        $r = new ReflectionProperty(Auth::class, 'user'); $r->setAccessible(true); $r->setValue(null, $u);
        $l = new ReflectionProperty(Auth::class, 'loaded'); $l->setAccessible(true); $l->setValue(null, true);
        self::$grants = null;
        $out = [];
        foreach (self::allCodes() as $c) { if (self::can($c, $projectId)) $out[] = $c; }
        self::$grants = $saveG; $r->setValue(null, $saveU);
        return $out;
    }
}
