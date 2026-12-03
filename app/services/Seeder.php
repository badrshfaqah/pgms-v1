<?php
/**
 * Base configuration (always installed) + optional, clearly-flagged demo data.
 */
class Seeder
{
    public static function roleMatrix(): array
    {
        $pm = ['projects.view', 'projects.edit', 'projects.close', 'members.manage', 'plan.edit', 'plan.baseline', 'tasks.update', 'deliverables.submit', 'status.update', 'risks.manage', 'changes.create', 'finance.view', 'finance.manage', 'meetings.manage', 'documents.view', 'documents.manage', 'benefits.manage', 'reports.view', 'reports.generate', 'reports.export'];
        return [
            // code => [ar, en, scope_level, perms]
            'sysadmin' => ['مدير النظام', 'System administrator', 'system', []],
            'executive' => ['الإدارة العليا والتنفيذية', 'Executive management', 'system', ['dashboard.executive', 'dashboard.governance', 'dashboard.unit', 'portfolios.view', 'projects.view', 'requests.view', 'reports.view', 'reports.export', 'finance.view', 'documents.view', 'compliance.view']],
            'pmo_manager' => ['مدير مكتب إدارة المشاريع', 'PMO manager', 'system', array_merge($pm, ['dashboard.executive', 'dashboard.pmo', 'dashboard.unit', 'dashboard.governance', 'portfolios.view', 'portfolios.manage', 'strategy.manage', 'requests.view', 'requests.review', 'projects.create', 'projects.delete', 'approvals.override', 'compliance.view', 'compliance.manage', 'audit.view', 'workflows.manage'])],
            'pmo_specialist' => ['أخصائي مكتب إدارة المشاريع', 'PMO specialist', 'system', ['dashboard.pmo', 'dashboard.governance', 'dashboard.unit', 'portfolios.view', 'requests.view', 'requests.review', 'projects.view', 'projects.edit', 'projects.create', 'members.manage', 'plan.edit', 'tasks.update', 'status.update', 'risks.manage', 'meetings.manage', 'documents.view', 'documents.manage', 'finance.view', 'reports.view', 'reports.generate', 'reports.export', 'compliance.view', 'compliance.manage']],
            'sector_manager' => ['مدير القطاع', 'Sector head', 'system', ['dashboard.unit', 'portfolios.view', 'projects.view', 'requests.view', 'requests.create', 'reports.view', 'reports.generate', 'reports.export', 'finance.view', 'documents.view']],
            'dept_manager' => ['مدير الإدارة', 'Department manager', 'system', ['dashboard.unit', 'projects.view', 'projects.create', 'requests.view', 'requests.create', 'reports.view', 'reports.export', 'finance.view', 'documents.view']],
            'finance_rep' => ['ممثل الإدارة المالية والمشتريات', 'Finance & procurement rep.', 'system', ['projects.view', 'finance.view', 'finance.manage', 'reports.view', 'reports.export', 'documents.view']],
            'strategy_rep' => ['ممثل الاستراتيجية والحوكمة والمخاطر', 'Strategy, governance & risk rep.', 'system', ['dashboard.governance', 'portfolios.view', 'projects.view', 'strategy.manage', 'risks.manage', 'reports.view', 'reports.export', 'compliance.view']],
            'auditor' => ['المراجع والمدقق', 'Reviewer / auditor', 'system', ['dashboard.governance', 'projects.view', 'reports.view', 'reports.export', 'finance.view', 'documents.view', 'audit.view', 'compliance.view']],
            'project_sponsor' => ['راعي المشروع', 'Project sponsor', 'project', ['projects.view', 'reports.view', 'reports.export', 'documents.view', 'finance.view']],
            'project_owner' => ['مالك المشروع', 'Project owner', 'project', ['projects.view', 'reports.view', 'documents.view', 'finance.view', 'status.update']],
            'project_manager' => ['مدير المشروع', 'Project manager', 'project', $pm],
            'deputy_pm' => ['نائب مدير المشروع', 'Deputy PM', 'project', array_values(array_diff($pm, ['projects.close', 'plan.baseline', 'members.manage']))],
            'team_lead' => ['قائد فريق العمل', 'Team lead', 'project', ['projects.view', 'plan.edit', 'tasks.update', 'deliverables.submit', 'status.update', 'risks.manage', 'documents.view', 'documents.manage', 'meetings.manage', 'reports.view']],
            'team_member' => ['عضو فريق العمل', 'Team member', 'project', ['projects.view', 'tasks.update', 'documents.view', 'documents.manage', 'reports.view']],
            'observer' => ['المراقب', 'Observer', 'project', ['projects.view', 'documents.view', 'reports.view']],
            'consultant' => ['استشاري / مستخدم خارجي', 'Consultant / external', 'project', ['projects.view', 'tasks.update', 'documents.view', 'documents.manage']],
        ];
    }

    public static function base(array $admin): void
    {
        $now = DB::now();
        $settings = [
            'system_name_ar' => 'منصة إدارة وحوكمة المشاريع', 'system_name_en' => 'Project Management & Governance Platform',
            'org_name_ar' => 'هيئة الإذاعة والتلفزيون', 'org_name_en' => 'Saudi Broadcasting Authority',
            'color_primary' => '#0b5c4b', 'color_secondary' => '#c59d5f', 'color_sidebar' => '#0e2a2a',
            'default_lang' => 'ar', 'session_timeout_min' => '60', 'password_min_length' => '10', 'max_login_attempts' => '5',
            'health_amber_gap' => '5', 'health_red_gap' => '15', 'stale_days' => '14', 'base_permissions' => 'requests.create',
            'upload_max_mb' => '20', 'cron_on_visit' => '1', 'report_reminder_day' => '25', 'default_sla_days' => '3',
            'rollup_weight' => 'weight', 'mail_enabled' => '0', 'mail_from' => 'pgms@localhost', 'installed_at' => $now,
        ];
        foreach ($settings as $k => $v) Settings::set($k, $v);

        $types = [['sector', 'قطاع', 'Sector'], ['agency', 'وكالة', 'Agency'], ['general_dept', 'إدارة عامة', 'General directorate'], ['dept', 'إدارة', 'Department'], ['section', 'قسم', 'Section'], ['unit', 'وحدة تنظيمية', 'Unit'], ['committee', 'لجنة', 'Committee'], ['team', 'فريق عمل', 'Team'], ['pmo', 'مكتب إدارة المشاريع', 'PMO'], ['authority', 'الهيئة', 'Authority']];
        foreach ($types as $i => $t) DB::insert('org_unit_types', ['code' => $t[0], 'name_ar' => $t[1], 'name_en' => $t[2], 'sort' => $i]);
        $tid = fn($c) => (int) DB::val('SELECT id FROM org_unit_types WHERE code = ?', [$c]);
        $root = DB::insert('org_units', ['parent_id' => null, 'type_id' => $tid('authority'), 'code' => 'SBA', 'name_ar' => 'هيئة الإذاعة والتلفزيون', 'name_en' => 'Saudi Broadcasting Authority', 'sort' => 0]);
        $pmoUnit = DB::insert('org_units', ['parent_id' => $root, 'type_id' => $tid('pmo'), 'code' => 'PMO', 'name_ar' => 'مكتب إدارة المشاريع', 'name_en' => 'Project Management Office', 'is_pmo' => 1, 'sort' => 1]);

        foreach (self::roleMatrix() as $code => [$ar, $en, $lvl, $perms]) {
            $rid = DB::insert('roles', ['code' => $code, 'name_ar' => $ar, 'name_en' => $en, 'scope_level' => $lvl, 'is_system' => 1, 'sort' => 0]);
            foreach ($perms as $p) DB::insert('role_permissions', ['role_id' => $rid, 'perm' => $p]);
        }

        $aid = DB::insert('users', ['username' => $admin['username'], 'email' => $admin['email'] ?? '', 'password_hash' => password_hash($admin['password'], PASSWORD_DEFAULT), 'full_name_ar' => $admin['name'] ?? 'مدير النظام', 'full_name_en' => 'System Administrator', 'job_title' => 'مدير النظام', 'unit_id' => $pmoUnit, 'lang' => 'ar', 'is_active' => 1, 'created_at' => $now]);
        DB::insert('user_roles', ['user_id' => $aid, 'role_id' => (int) DB::val("SELECT id FROM roles WHERE code = 'sysadmin'"), 'scope_type' => 'system', 'created_at' => $now]);

        $lk = [
            'project_category' => ['المشاريع الاستراتيجية', 'مشاريع التحول الرقمي', 'المشاريع التقنية', 'المشاريع الإعلامية', 'مشاريع البث والإنتاج', 'المشاريع التشغيلية', 'المشاريع التطويرية', 'مشاريع البنية التحتية', 'المشاريع الإنشائية'],
            'risk_category' => ['تقنية', 'مالية', 'تشغيلية', 'تعاقدية', 'موارد بشرية', 'تنظيمية وامتثال', 'جدول زمني', 'أمن معلومات'],
            'doc_category' => ['ميثاق المشروع', 'الخطط والجداول', 'العقود', 'الدراسات', 'التقارير', 'محاضر الاجتماعات', 'مستندات التسليم', 'الاعتمادات', 'مستندات الإثبات'],
        ];
        $en = ['project_category' => ['Strategic', 'Digital transformation', 'Technical', 'Media', 'Broadcast & production', 'Operational', 'Development', 'Infrastructure', 'Construction'],
            'risk_category' => ['Technical', 'Financial', 'Operational', 'Contractual', 'Human resources', 'Regulatory & compliance', 'Schedule', 'Information security'],
            'doc_category' => ['Project charter', 'Plans & schedules', 'Contracts', 'Studies', 'Reports', 'Meeting minutes', 'Handover documents', 'Approvals', 'Evidence']];
        foreach ($lk as $type => $names) foreach ($names as $i => $n) DB::insert('lookups', ['type' => $type, 'name_ar' => $n, 'name_en' => $en[$type][$i], 'sort' => $i, 'is_active' => 1]);

        $tpl = DB::insert('lifecycle_templates', ['name_ar' => 'دورة الحياة القياسية', 'name_en' => 'Standard lifecycle', 'is_default' => 1]);
        $phases = [['request', 'تقديم طلب المشروع', 'Request', 'none'], ['study', 'الدراسة والتقييم', 'Assessment', 'none'], ['approval', 'الاعتماد', 'Approval', 'none'], ['initiation', 'تأسيس المشروع', 'Initiation', 'none'], ['charter', 'إعداد ميثاق المشروع', 'Charter', 'none'], ['planning', 'التخطيط', 'Planning', 'charter_approved'], ['plan_approval', 'اعتماد الخطة', 'Plan approval', 'none'], ['execution', 'التنفيذ', 'Execution', 'plan_approved'], ['monitoring', 'المراقبة والتحكم', 'Monitoring & control', 'none'], ['handover', 'تسليم المخرجات', 'Handover', 'none'], ['closure', 'الإغلاق', 'Closure', 'deliverables_accepted'], ['benefits', 'قياس المنافع والنتائج', 'Benefits realisation', 'closure_approved']];
        foreach ($phases as $i => $ph) DB::insert('lifecycle_phases', ['template_id' => $tpl, 'sort' => $i + 1, 'code' => $ph[0], 'name_ar' => $ph[1], 'name_en' => $ph[2], 'gate_rule' => $ph[3]]);
        $tpl2 = DB::insert('lifecycle_templates', ['name_ar' => 'دورة حياة مختصرة (مشاريع صغيرة)', 'name_en' => 'Light lifecycle (small projects)', 'is_default' => 0]);
        foreach ([['initiation', 'التأسيس', 'Initiation', 'none'], ['planning', 'التخطيط', 'Planning', 'none'], ['execution', 'التنفيذ', 'Execution', 'plan_approved'], ['closure', 'الإغلاق', 'Closure', 'deliverables_accepted']] as $i => $ph) DB::insert('lifecycle_phases', ['template_id' => $tpl2, 'sort' => $i + 1, 'code' => $ph[0], 'name_ar' => $ph[1], 'name_en' => $ph[2], 'gate_rule' => $ph[3]]);

        $flows = [
            ['request', 'اعتماد طلب مشروع', [[1, 'مراجعة مدير الإدارة', 'unit_manager', ''], [2, 'تقييم واعتماد مكتب إدارة المشاريع', 'role', 'pmo_manager']]],
            ['charter', 'اعتماد ميثاق المشروع', [[1, 'مراجعة مكتب إدارة المشاريع', 'role', 'pmo_manager'], [2, 'اعتماد راعي المشروع', 'project_role', 'project_sponsor']]],
            ['plan', 'اعتماد خطة المشروع والجدول الزمني', [[1, 'اعتماد مكتب إدارة المشاريع', 'role', 'pmo_manager']]],
            ['deliverable', 'قبول المخرجات من الجهة المستفيدة', [[1, 'قبول مالك المشروع (الجهة المستفيدة)', 'project_role', 'project_owner']]],
            ['change', 'اعتماد طلب تغيير', [[1, 'دراسة الأثر - مكتب إدارة المشاريع', 'role', 'pmo_manager'], [2, 'اعتماد راعي المشروع', 'project_role', 'project_sponsor']]],
            ['report', 'اعتماد التقرير الدوري', [[1, 'مراجعة مكتب إدارة المشاريع', 'role', 'pmo_specialist']]],
            ['closure', 'اعتماد إغلاق المشروع', [[1, 'تأكيد مالك المشروع', 'project_role', 'project_owner'], [2, 'مراجعة مكتب إدارة المشاريع', 'role', 'pmo_manager'], [3, 'اعتماد راعي المشروع', 'project_role', 'project_sponsor']]],
        ];
        foreach ($flows as [$et, $name, $steps]) {
            $fid = DB::insert('approval_flows', ['entity_type' => $et, 'name' => $name, 'priority' => 0, 'is_active' => 1]);
            foreach ($steps as [$o, $sn, $at, $ref]) DB::insert('approval_flow_steps', ['flow_id' => $fid, 'step_order' => $o, 'name' => $sn, 'approver_type' => $at, 'approver_ref' => $ref, 'sla_days' => 3]);
        }
        $fid = DB::insert('approval_flows', ['entity_type' => 'change', 'name' => 'طلب تغيير عالي القيمة (≥ 1,000,000)', 'min_amount' => 1000000, 'priority' => 10, 'is_active' => 1]);
        foreach ([[1, 'دراسة الأثر - مكتب إدارة المشاريع', 'role', 'pmo_manager'], [2, 'اعتماد راعي المشروع', 'project_role', 'project_sponsor'], [2, 'رأي الإدارة المالية', 'role', 'finance_rep'], [3, 'اعتماد الإدارة التنفيذية', 'role', 'executive']] as [$o, $sn, $at, $ref]) DB::insert('approval_flow_steps', ['flow_id' => $fid, 'step_order' => $o, 'name' => $sn, 'approver_type' => $at, 'approver_ref' => $ref, 'sla_days' => 5]);

        foreach ([['الارتباط بالأهداف الاستراتيجية', 'Strategic alignment', 30], ['الأثر المؤسسي والمنافع المتوقعة', 'Organisational impact', 25], ['الجاهزية وانخفاض المخاطر', 'Readiness & low risk', 15], ['التكلفة مقابل العائد', 'Cost vs. return', 15], ['الإلحاح والالتزامات التنظيمية', 'Urgency & mandates', 15]] as $c) {
            DB::insert('scoring_criteria', ['name_ar' => $c[0], 'name_en' => $c[1], 'weight' => $c[2], 'is_active' => 1]);
        }

        $reqs = [
            ['5.11.2-1', 'استخدام الأنظمة والأدوات الرقمية الخاصة بإدارة المشاريع ورقمنة عمليات طلب وتخطيط وضبط ومراقبة ومتابعة المشاريع والمهام والجداول الزمنية', 'أربع عينات حديثة من شاشات النظام تغطي: طلب المشروع، التخطيط، المتابعة والتقارير، التسليمات.', 4],
            ['5.11.2-2', 'ربط نظام إدارة المشاريع مع أنظمة متابعة الخطط الاستراتيجية والمبادرات والأنظمة المالية والمشتريات والأنظمة الرقابية والمحاسبية وأنظمة الموارد البشرية', 'عينة واحدة توضح جميع عمليات الربط والتكامل بين نظام إدارة المشاريع والأنظمة الداخلية الأخرى.', 1],
            ['5.11.2-3', 'ضبط الصلاحيات الخاصة بفريق إدارة المشروع والإدارات الأخرى التي ينتمون لها من خلال النظام التقني المستخدم', 'ثلاث عينات حديثة من النظام توضح ضبط الصلاحيات الخاصة بفريق إدارة المشروع والإدارات الأخرى.', 3],
            ['5.11.2-4', 'إصدار تقارير دورية تظهر مراقبة معالم ومخرجات المشاريع في الجهة، يتم من خلالها توضيح نسبة إنجاز كل معلم ومخرج', 'ثلاث عينات حديثة من التقارير الدورية التي توضح نسب إنجاز المعالم والمخرجات.', 3],
        ];
        foreach ($reqs as [$c, $t, $e, $n]) DB::insert('compliance_requirements', ['code' => $c, 'title' => $t, 'evidence_needed' => $e, 'evidence_count' => $n, 'status' => 'not_started', 'updated_at' => $now]);

        foreach ([['strategy', 'نظام متابعة الخطط الاستراتيجية والمبادرات'], ['finance', 'النظام المالي'], ['procurement', 'نظام المشتريات والعقود'], ['audit', 'النظام الرقابي والمحاسبي'], ['hr', 'نظام الموارد البشرية']] as [$t, $n]) {
            DB::insert('integrations', ['name' => $n, 'system_type' => $t, 'direction' => 'both', 'mode' => 'test', 'status' => 'not_configured', 'auth_type' => 'bearer', 'notes' => 'بانتظار تزويد الهيئة ببيانات الربط والتصاريح.', 'created_at' => $now]);
        }
    }

    /* ======================= DEMO DATA ======================= */
    public static function demo(): void
    {
        mt_srand(20261203);
        $now = DB::now();
        $today = DB::today();
        $d = fn(int $days) => date('Y-m-d', strtotime("$today " . ($days >= 0 ? '+' : '') . "$days days"));
        $tid = fn($c) => (int) DB::val('SELECT id FROM org_unit_types WHERE code = ?', [$c]);
        $root = (int) DB::val("SELECT id FROM org_units WHERE code = 'SBA'");
        $pmoUnit = (int) DB::val("SELECT id FROM org_units WHERE code = 'PMO'");
        $role = fn($c) => (int) DB::val('SELECT id FROM roles WHERE code = ?', [$c]);
        $cat = fn($i) => (int) DB::val("SELECT id FROM lookups WHERE type = 'project_category' ORDER BY sort LIMIT 1 OFFSET $i");

        $U = [];
        $unit = function ($code, $parent, $type, $ar, $en) use ($tid) { return DB::insert('org_units', ['parent_id' => $parent, 'type_id' => $tid($type), 'code' => 'D-' . $code, 'name_ar' => $ar, 'name_en' => $en, 'is_active' => 1]); };
        $U['tv'] = $unit('TV', $root, 'sector', 'قطاع التلفزيون', 'Television sector');
        $U['radio'] = $unit('RAD', $root, 'sector', 'قطاع الإذاعة', 'Radio sector');
        $U['tech'] = $unit('TECH', $root, 'sector', 'قطاع التقنية والتحول الرقمي', 'Technology & digital sector');
        $U['shared'] = $unit('SS', $root, 'sector', 'قطاع الخدمات المشتركة', 'Shared services sector');
        $U['strategy'] = $unit('STR', $root, 'general_dept', 'الإدارة العامة للاستراتيجية والتميز', 'Strategy & excellence');
        $U['it'] = $unit('IT', $U['tech'], 'general_dept', 'الإدارة العامة لتقنية المعلومات', 'IT directorate');
        $U['infra'] = $unit('INF', $U['it'], 'dept', 'إدارة البنية التحتية', 'Infrastructure dept.');
        $U['apps'] = $unit('APP', $U['it'], 'dept', 'إدارة التطبيقات', 'Applications dept.');
        $U['dx'] = $unit('DX', $U['tech'], 'dept', 'إدارة التحول الرقمي', 'Digital transformation dept.');
        $U['prod'] = $unit('PROD', $U['tv'], 'general_dept', 'الإدارة العامة للإنتاج', 'Production directorate');
        $U['bcast'] = $unit('BC', $U['tv'], 'dept', 'إدارة البث والإرسال', 'Broadcast & transmission');
        $U['news'] = $unit('NEWS', $U['radio'], 'dept', 'إدارة الأخبار الإذاعية', 'Radio news dept.');
        $U['fin'] = $unit('FIN', $U['shared'], 'dept', 'الإدارة المالية', 'Finance dept.');
        $U['proc'] = $unit('PRC', $U['shared'], 'dept', 'إدارة المشتريات والعقود', 'Procurement dept.');
        $U['hr'] = $unit('HR', $U['shared'], 'dept', 'إدارة الموارد البشرية', 'HR dept.');

        $pw = password_hash('Demo@12345', PASSWORD_DEFAULT);
        $people = [
            'exec' => ['م. عبدالله السبيعي', 'Abdullah Alsubaie', 'نائب الرئيس التنفيذي', $root],
            'pmo' => ['أ. نورة القحطاني', 'Noura Alqahtani', 'مدير مكتب إدارة المشاريع', $pmoUnit],
            'pmo2' => ['أ. خالد العتيبي', 'Khalid Alotaibi', 'أخصائي إدارة مشاريع', $pmoUnit],
            'techhead' => ['م. فهد الدوسري', 'Fahad Aldosari', 'رئيس قطاع التقنية', $U['tech']],
            'itmgr' => ['م. سلطان الحربي', 'Sultan Alharbi', 'مدير عام تقنية المعلومات', $U['it']],
            'tvhead' => ['أ. ريم الشهري', 'Reem Alshehri', 'رئيس قطاع التلفزيون', $U['tv']],
            'pm1' => ['م. محمد الغامدي', 'Mohammed Alghamdi', 'مدير مشروع', $U['dx']],
            'pm2' => ['م. سارة الزهراني', 'Sarah Alzahrani', 'مدير مشروع', $U['infra']],
            'pm3' => ['أ. ماجد المطيري', 'Majed Almutairi', 'مدير مشروع', $U['prod']],
            'dev1' => ['م. يوسف العنزي', 'Yousef Alanazi', 'مهندس برمجيات', $U['apps']],
            'dev2' => ['م. هند الشمري', 'Hind Alshammari', 'محلل نظم', $U['apps']],
            'eng1' => ['م. تركي البقمي', 'Turki Albogami', 'مهندس بث', $U['bcast']],
            'eng2' => ['م. أحمد الرشيدي', 'Ahmed Alrashidi', 'مهندس شبكات', $U['infra']],
            'fin1' => ['أ. لمى الجهني', 'Lama Aljohani', 'محاسب مشاريع', $U['fin']],
            'aud1' => ['أ. بندر الخالدي', 'Bandar Alkhalidi', 'مراجع داخلي', $U['strategy']],
            'cons' => ['م. جون سميث', 'John Smith', 'استشاري خارجي', null],
        ];
        $P = [];
        foreach ($people as $k => [$ar, $en, $job, $unitId]) {
            $P[$k] = DB::insert('users', ['username' => 'demo.' . $k, 'email' => "demo.$k@example.sa", 'password_hash' => $pw, 'full_name_ar' => $ar, 'full_name_en' => $en, 'job_title' => $job, 'unit_id' => $unitId, 'lang' => 'ar', 'is_active' => 1, 'is_external' => $k === 'cons' ? 1 : 0, 'is_demo' => 1, 'created_at' => $now]);
        }
        foreach (['pm1' => 'techhead', 'pm2' => 'itmgr', 'dev1' => 'itmgr', 'dev2' => 'itmgr', 'eng2' => 'itmgr', 'itmgr' => 'techhead', 'pm3' => 'tvhead', 'eng1' => 'tvhead', 'pmo2' => 'pmo', 'techhead' => 'exec', 'tvhead' => 'exec', 'pmo' => 'exec'] as $a => $b) DB::update('users', ['manager_id' => $P[$b]], 'id = ?', [$P[$a]]);
        foreach (['tech' => 'techhead', 'it' => 'itmgr', 'tv' => 'tvhead'] as $u => $p) DB::update('org_units', ['manager_id' => $P[$p]], 'id = ?', [$U[$u]]);
        DB::update('org_units', ['manager_id' => $P['pmo']], 'id = ?', [$pmoUnit]);
        DB::update('org_units', ['manager_id' => $P['exec']], 'id = ?', [$root]);
        $grant = fn($u, $r, $st = 'system', $sid = null) => DB::insert('user_roles', ['user_id' => $P[$u], 'role_id' => $role($r), 'scope_type' => $st, 'scope_id' => $sid, 'created_at' => $now]);
        $grant('exec', 'executive'); $grant('pmo', 'pmo_manager'); $grant('pmo2', 'pmo_specialist');
        $grant('techhead', 'sector_manager', 'unit', $U['tech']); $grant('itmgr', 'dept_manager', 'unit', $U['it']); $grant('tvhead', 'sector_manager', 'unit', $U['tv']);
        $grant('fin1', 'finance_rep'); $grant('aud1', 'auditor');

        // strategy
        $obj = [];
        foreach ([['SO1', 'تقديم محتوى إعلامي وطني تنافسي ومؤثر'], ['SO2', 'التحول إلى منظومة بث وإنتاج رقمية متكاملة'], ['SO3', 'رفع كفاءة الإنفاق والتميز التشغيلي'], ['SO4', 'تمكين الكفاءات الوطنية وبناء القدرات']] as [$c, $n]) {
            $obj[$c] = DB::insert('strategic_objectives', ['code' => $c, 'name_ar' => $n, 'perspective' => 'المؤسسي', 'external_ref' => 'STR-' . $c, 'is_active' => 1]);
        }
        DB::insert('kpis', ['objective_id' => $obj['SO2'], 'name' => 'نسبة الخدمات المؤتمتة', 'unit' => '%', 'baseline' => 40, 'target' => 85, 'actual' => 58]);
        DB::insert('kpis', ['objective_id' => $obj['SO1'], 'name' => 'نسبة المشاهدة الرقمية', 'unit' => '%', 'baseline' => 20, 'target' => 45, 'actual' => 31]);
        DB::insert('kpis', ['objective_id' => $obj['SO3'], 'name' => 'نسبة المشاريع المنجزة في موعدها', 'unit' => '%', 'baseline' => 55, 'target' => 80, 'actual' => 64]);

        $pf1 = DB::insert('portfolios', ['code' => 'PF-DX', 'name_ar' => 'محفظة التحول الرقمي', 'name_en' => 'Digital transformation portfolio', 'owner_id' => $P['techhead'], 'unit_id' => $U['tech'], 'is_demo' => 1, 'created_at' => $now]);
        $pf2 = DB::insert('portfolios', ['code' => 'PF-MED', 'name_ar' => 'محفظة المحتوى والبث', 'name_en' => 'Content & broadcast portfolio', 'owner_id' => $P['tvhead'], 'unit_id' => $U['tv'], 'is_demo' => 1, 'created_at' => $now]);
        $pg1 = DB::insert('programs', ['portfolio_id' => $pf1, 'code' => 'PG-ERP', 'name_ar' => 'برنامج الأنظمة المؤسسية', 'name_en' => 'Enterprise systems program', 'manager_id' => $P['itmgr'], 'is_demo' => 1, 'created_at' => $now]);
        $pg2 = DB::insert('programs', ['portfolio_id' => $pf2, 'code' => 'PG-HD', 'name_ar' => 'برنامج تحديث منظومة البث', 'name_en' => 'Broadcast modernisation program', 'manager_id' => $P['tvhead'], 'is_demo' => 1, 'created_at' => $now]);

        $tpl = (int) DB::val('SELECT id FROM lifecycle_templates WHERE is_default = 1');
        $phase = fn($code) => (int) DB::val('SELECT id FROM lifecycle_phases WHERE template_id = ? AND code = ?', [$tpl, $code]);

        // [code, name, en, cat, unit, program, portfolio, pm, sponsor, owner, startOffset, durationDays, budget, phase, status, progress factor, objective]
        $projects = [
            ['PRJ-2026-001', 'منصة إدارة وحوكمة المشاريع', 'Project governance platform', 1, 'dx', $pg1, $pf1, 'pm1', 'techhead', 'pmo', -120, 240, 1800000, 'execution', 'active', 1.0, 'SO3'],
            ['PRJ-2026-002', 'ترقية مركز البيانات الرئيسي', 'Main data centre upgrade', 7, 'infra', $pg1, $pf1, 'pm2', 'itmgr', 'itmgr', -200, 330, 9500000, 'execution', 'active', 0.7, 'SO2'],
            ['PRJ-2026-003', 'التحول إلى البث عالي الدقة 4K', '4K broadcast transition', 4, 'bcast', $pg2, $pf2, 'pm3', 'tvhead', 'tvhead', -150, 400, 22000000, 'execution', 'active', 0.85, 'SO2'],
            ['PRJ-2026-004', 'تطبيق المنصة الرقمية للمحتوى', 'Digital content app', 3, 'apps', null, $pf2, 'pm1', 'tvhead', 'tvhead', -90, 210, 4200000, 'execution', 'active', 1.1, 'SO1'],
            ['PRJ-2026-005', 'أتمتة إجراءات الموارد البشرية', 'HR process automation', 1, 'apps', $pg1, $pf1, 'pm2', 'itmgr', 'pmo', -60, 180, 2100000, 'planning', 'planning', 0.9, 'SO4'],
            ['PRJ-2026-006', 'استوديو الأخبار الافتراضي', 'Virtual news studio', 4, 'prod', $pg2, $pf2, 'pm3', 'tvhead', 'tvhead', -300, 270, 7800000, 'handover', 'active', 0.95, 'SO1'],
            ['PRJ-2025-014', 'نظام أرشفة المحتوى المرئي', 'Video archive system', 2, 'dx', null, $pf1, 'pm1', 'techhead', 'techhead', -420, 330, 3600000, 'benefits', 'closed', 1.0, 'SO2'],
        ];
        $pids = [];
        foreach ($projects as $i => [$code, $name, $en, $ci, $uk, $prog, $pf, $pm, $sp, $ow, $so, $dur, $budget, $ph, $status, $f, $ob]) {
            $start = $d($so); $end = date('Y-m-d', strtotime("$start +$dur days"));
            $pid = DB::insert('projects', ['code' => $code, 'name_ar' => $name, 'name_en' => $en, 'description' => 'مشروع افتراضي لأغراض العرض والاختبار.', 'program_id' => $prog, 'portfolio_id' => $pf, 'category_id' => $cat($ci), 'owner_unit_id' => $U[$uk], 'sponsor_id' => $P[$sp], 'owner_id' => $P[$ow], 'manager_id' => $P[$pm], 'template_id' => $tpl, 'phase_id' => $phase($ph), 'status' => $status, 'priority' => ['high', 'critical', 'high', 'medium', 'medium', 'high', 'medium'][$i], 'start_date' => $start, 'end_date' => $end, 'actual_start' => $start, 'actual_end' => $status === 'closed' ? $d(-80) : null, 'budget_estimated' => $budget * 1.1, 'budget_approved' => $budget, 'progress_method' => 'milestones', 'weight' => $budget > 5000000 ? 3 : ($budget > 2000000 ? 2 : 1), 'plan_status' => $status === 'planning' ? 'draft' : 'approved', 'last_update_at' => date('Y-m-d H:i:s', strtotime('-' . ($i * 4 + 1) . ' days')), 'is_demo' => 1, 'created_by' => $P['pmo'], 'created_at' => $now]);
            $pids[$code] = $pid;
            DB::insert('project_objectives', ['project_id' => $pid, 'objective_id' => $obj[$ob], 'contribution' => 100]);
            if ($uk !== 'dx') DB::insert('project_units', ['project_id' => $pid, 'unit_id' => $U['dx']]);
            // team
            $members = [[$pm, 'project_manager'], [$sp, 'project_sponsor'], [$ow, 'project_owner'], ['dev1', 'team_lead'], ['dev2', 'team_member'], ['eng2', 'team_member'], ['aud1', 'observer'], ['pmo2', 'observer']];
            if (in_array($uk, ['bcast', 'prod'], true)) { $members[3] = ['eng1', 'team_lead']; }
            if ($i === 0) $members[] = ['cons', 'consultant'];
            $team = DB::insert('project_teams', ['project_id' => $pid, 'name' => 'الفريق الفني', 'lead_id' => $P[$members[3][0]], 'unit_id' => $U[$uk]]);
            $seen = [];
            foreach ($members as [$mk, $rc]) { if (isset($seen[$mk . $rc])) continue; $seen[$mk . $rc] = 1; DB::insert('project_members', ['project_id' => $pid, 'user_id' => $P[$mk], 'role_id' => $role($rc), 'team_id' => in_array($rc, ['team_lead', 'team_member', 'consultant'], true) ? $team : null, 'allocation' => 50, 'created_at' => $now]); }
            DB::insert('project_charters', ['project_id' => $pid, 'objectives' => "• تحقيق أهداف $name وفق النطاق المعتمد.\n• رفع كفاءة الأداء المؤسسي.", 'scope' => 'يشمل التحليل والتصميم والتنفيذ والتشغيل التجريبي والتسليم.', 'out_of_scope' => 'الأعمال التشغيلية بعد فترة الضمان.', 'stakeholders' => 'الإدارة العليا، مكتب إدارة المشاريع، الإدارات المستفيدة.', 'success_criteria' => 'التسليم في الموعد وضمن الميزانية وقبول جميع المخرجات.', 'status' => $status === 'planning' ? 'draft' : 'approved', 'approved_at' => $status === 'planning' ? null : $start . ' 10:00:00', 'updated_at' => $now]);

            // milestones/deliverables/tasks: 4 milestones equally spaced
            $msNames = ['اكتمال التحليل والتصميم', 'اكتمال التطوير والتجهيز', 'الاختبار والتشغيل التجريبي', 'الإطلاق والتسليم النهائي'];
            $dlvNames = [['وثيقة المتطلبات', 'التصميم التفصيلي'], ['حزمة التنفيذ الأولى', 'حزمة التنفيذ الثانية'], ['تقرير اختبارات القبول', 'تقرير التشغيل التجريبي'], ['التدريب ونقل المعرفة', 'محضر التسليم النهائي']];
            $elapsedPct = max(0, min(100, 100 * (strtotime($today) - strtotime($start)) / max(1, strtotime($end) - strtotime($start))));
            $sort = 0;
            foreach ($msNames as $mi => $mn) {
                $ms0 = date('Y-m-d', strtotime($start . ' +' . (int) ($dur * $mi / 4) . ' days'));
                $ms1 = date('Y-m-d', strtotime($start . ' +' . (int) ($dur * ($mi + 1) / 4) . ' days'));
                $mid = DB::insert('milestones', ['project_id' => $pid, 'name' => $mn, 'weight' => [20, 35, 25, 20][$mi], 'owner_id' => $P[$pm], 'start_date' => $ms0, 'planned_date' => $ms1, 'sort' => $mi]);
                $parent = DB::insert('tasks', ['project_id' => $pid, 'wbs_code' => ($mi + 1) . '', 'name' => $mn, 'start_date' => $ms0, 'end_date' => $ms1, 'weight' => [20, 35, 25, 20][$mi], 'sort' => $sort++, 'created_at' => $now]);
                foreach ($dlvNames[$mi] as $di => $dn) {
                    $d0 = date('Y-m-d', strtotime($ms0 . ' +' . (int) ($dur / 8 * $di) . ' days'));
                    $d1 = date('Y-m-d', strtotime($ms0 . ' +' . (int) ($dur / 8 * ($di + 1)) . ' days'));
                    $timePct = Progress::timePct($d0, $d1);
                    $act = min(100, round($timePct * $f * (0.85 + mt_rand(0, 30) / 100) / 5) * 5);
                    if ($status === 'closed') $act = 100;
                    $dst = $act >= 100 ? ($d1 < $d(-10) ? 'accepted' : 'submitted') : ($act > 0 ? 'in_progress' : 'not_started');
                    $did = DB::insert('deliverables', ['project_id' => $pid, 'milestone_id' => $mid, 'name' => $dn, 'weight' => 50, 'owner_id' => $P[$members[3][0]], 'beneficiary_unit_id' => $U[$uk], 'acceptance_criteria' => 'مطابقة المواصفات المعتمدة واجتياز اختبارات القبول.', 'start_date' => $d0, 'due_date' => $d1, 'status' => $dst, 'delivered_at' => in_array($dst, ['accepted', 'submitted'], true) ? $d1 . ' 12:00:00' : null, 'accepted_at' => $dst === 'accepted' ? date('Y-m-d', strtotime("$d1 +5 days")) . ' 12:00:00' : null, 'progress_manual' => $act, 'sort' => $di]);
                    $tasks = ['إعداد', 'تنفيذ', 'مراجعة'];
                    foreach ($tasks as $ti => $tn) {
                        $t0 = date('Y-m-d', strtotime($d0 . ' +' . (int) (($dur / 8) * $ti / 3) . ' days'));
                        $t1 = date('Y-m-d', strtotime($d0 . ' +' . (int) (($dur / 8) * ($ti + 1) / 3) . ' days'));
                        $tp = $status === 'closed' ? 100 : min(100, round(Progress::timePct($t0, $t1) * $f * (0.8 + mt_rand(0, 40) / 100) / 10) * 10);
                        $ts = $tp >= 100 ? 'done' : ($tp > 0 ? (mt_rand(0, 9) === 0 ? 'blocked' : 'in_progress') : 'todo');
                        $assignee = [$members[3][0], 'dev2', 'eng2'][$ti];
                        DB::insert('tasks', ['project_id' => $pid, 'parent_id' => $parent, 'deliverable_id' => $did, 'wbs_code' => ($mi + 1) . '.' . ($di * 3 + $ti + 1), 'name' => "$tn – $dn", 'assignee_id' => $P[$assignee], 'team_id' => $team, 'priority' => ['medium', 'high', 'medium'][$ti], 'status' => $ts, 'start_date' => $t0, 'end_date' => $t1, 'actual_start' => $tp > 0 ? $t0 : null, 'actual_end' => $ts === 'done' ? $t1 : null, 'weight' => [1, 2, 1][$ti], 'progress' => $tp, 'est_hours' => [16, 40, 12][$ti], 'sort' => $sort++, 'created_by' => $P[$pm], 'created_at' => $now]);
                    }
                }
            }
            // dependencies between consecutive milestone summary tasks
            $sums = DB::col('SELECT id FROM tasks WHERE project_id = ? AND parent_id IS NULL ORDER BY sort', [$pid]);
            for ($k = 1; $k < count($sums); $k++) DB::insert('task_dependencies', ['task_id' => $sums[$k], 'depends_on_id' => $sums[$k - 1], 'dep_type' => 'FS']);

            // risks & issues
            $rk = [['تأخر توريد الأجهزة من المورد', 4, 4, 'mitigate', 'متابعة أسبوعية مع المورد وتفعيل غرامات التأخير'], ['نقص الكفاءات المتخصصة', 3, 3, 'transfer', 'الاستعانة بالاستشاري ونقل المعرفة'], ['تغير المتطلبات من الجهة المستفيدة', 3, 4, 'avoid', 'تجميد النطاق بعد اعتماد الميثاق وإدارة التغيير']];
            foreach ($rk as $ri => [$rt, $pr, $im, $rs, $rp]) {
                if (($i + $ri) % 3 === 2 && $i > 1) continue;
                DB::insert('risks', ['project_id' => $pid, 'title' => $rt, 'category_id' => (int) DB::val("SELECT id FROM lookups WHERE type = 'risk_category' ORDER BY sort LIMIT 1 OFFSET " . ($ri * 2)), 'probability' => $pr, 'impact' => $im + ($i === 1 ? 1 : 0), 'score' => $pr * ($im + ($i === 1 ? 1 : 0)), 'owner_id' => $P[$pm], 'response_strategy' => $rs, 'response_plan' => $rp, 'status' => $status === 'closed' ? 'closed' : 'open', 'created_by' => $P[$pm], 'created_at' => $now]);
            }
            if ($status !== 'closed') DB::insert('issues', ['project_id' => $pid, 'title' => 'تأخر اعتماد التصاميم من الجهة المستفيدة', 'priority' => 'high', 'owner_id' => $P[$ow], 'status' => $i === 1 ? 'escalated' : 'open', 'due_date' => $d(7), 'created_by' => $P[$pm], 'created_at' => $now]);
            // finance
            DB::insert('budget_lines', ['project_id' => $pid, 'category' => 'رأسمالي', 'description' => 'أجهزة وتراخيص', 'estimated' => $budget * 0.65, 'approved' => $budget * 0.6, 'fiscal_year' => (int) date('Y')]);
            DB::insert('budget_lines', ['project_id' => $pid, 'category' => 'تشغيلي', 'description' => 'خدمات تنفيذ واستشارات', 'estimated' => $budget * 0.45, 'approved' => $budget * 0.4, 'fiscal_year' => (int) date('Y')]);
            $cid = DB::insert('contracts', ['project_id' => $pid, 'vendor' => ['شركة الحلول المتقدمة', 'شركة الأنظمة الرقمية', 'مؤسسة تقنيات البث'][$i % 3], 'contract_no' => 'C-' . (2026000 + $i * 7), 'title' => 'عقد تنفيذ ' . $name, 'value' => $budget * 0.8, 'start_date' => $start, 'end_date' => $end, 'status' => $status === 'closed' ? 'completed' : 'active']);
            DB::insert('costs', ['project_id' => $pid, 'cost_type' => 'commitment', 'amount' => $budget * 0.8, 'cost_date' => $start, 'contract_id' => $cid, 'description' => 'التزام العقد الرئيسي', 'source' => 'manual', 'created_at' => $now]);
            $spentF = $status === 'closed' ? 0.97 : min(0.95, $elapsedPct / 100 * ($i === 1 ? 1.25 : 0.9));
            DB::insert('costs', ['project_id' => $pid, 'cost_type' => 'payment', 'amount' => round($budget * $spentF * 0.7), 'cost_date' => $d(-30), 'contract_id' => $cid, 'description' => 'دفعات مستخلصات', 'source' => 'manual', 'created_at' => $now]);
            DB::insert('costs', ['project_id' => $pid, 'cost_type' => 'expense', 'amount' => round($budget * $spentF * 0.3), 'cost_date' => $d(-10), 'description' => 'مصروفات تشغيلية', 'source' => 'manual', 'created_at' => $now]);
            DB::insert('benefits', ['project_id' => $pid, 'name' => 'خفض زمن الإجراءات', 'kpi' => 'متوسط زمن الإجراء (يوم)', 'baseline' => 10, 'target' => 3, 'actual' => $status === 'closed' ? 4 : null, 'measure_date' => $status === 'closed' ? $d(-20) : null, 'status' => $status === 'closed' ? 'tracking' : 'planned']);
            if ($status === 'closed') DB::insert('lessons', ['project_id' => $pid, 'category' => 'التخطيط', 'description' => 'التأخر في تجهيز البيئات أثّر على الاختبارات.', 'recommendation' => 'تجهيز بيئات الاختبار ضمن مرحلة التخطيط.', 'created_by' => $P[$pm], 'created_at' => $now]);
            Baseline::create($pid, 'Baseline v1');
            Progress::recalcProject($pid);
            // synthetic history (demo only)
            $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
            for ($w = 16; $w >= 1; $w--) {
                $dt = $d(-7 * $w);
                if ($dt < $start) continue;
                $pl = Progress::timePct($start, $end, $dt);
                $ac = round((float) $p['progress_actual'] * max(0, (strtotime($dt) - strtotime($start))) / max(1, (strtotime($today) - strtotime($start))), 2);
                Progress::snapshot('project', $pid, $pl, min($ac, 100), min($ac * 0.7, (float) $p['progress_approved']), $dt);
            }
        }
        // one change request and one pending deliverable approval etc.
        $p2 = $pids['PRJ-2026-002'];
        $cr = DB::insert('change_requests', ['project_id' => $p2, 'ref_no' => 'CR-001', 'title' => 'تمديد مدة التوريد 30 يومًا', 'change_type' => 'schedule', 'description' => 'طلب المورد تمديد مدة توريد الخوادم.', 'justification' => 'نقص عالمي في الشرائح.', 'impact_schedule_days' => 30, 'impact_cost' => 0, 'status' => 'draft', 'requested_by' => $P['pm2'], 'created_at' => $now]);

        // requests
        DB::insert('project_requests', ['ref_no' => 'REQ-2026-0007', 'title' => 'منصة الذكاء الاصطناعي للترجمة الآلية للمحتوى', 'unit_id' => $U['news'], 'requested_by' => $P['pm3'], 'category_id' => $cat(1), 'objective_id' => $obj['SO1'], 'objectives' => 'ترجمة آلية فورية للمحتوى الإخباري.', 'justification' => 'الوصول لجمهور دولي.', 'scope' => 'تحليل، تطوير، تكامل مع نظام الأخبار.', 'beneficiary' => 'قطاع الإذاعة', 'est_budget' => 2500000, 'est_duration_months' => 9, 'impact' => 'زيادة الوصول الدولي 30%', 'status' => 'draft', 'is_demo' => 1, 'created_at' => $now]);
        DB::insert('project_requests', ['ref_no' => 'REQ-2026-0006', 'title' => 'تحديث شبكة الإرسال الإذاعي FM', 'unit_id' => $U['radio'], 'requested_by' => $P['eng1'], 'category_id' => $cat(4), 'objective_id' => $obj['SO2'], 'objectives' => 'رفع جودة التغطية.', 'justification' => 'تقادم المعدات.', 'scope' => 'استبدال 12 محطة.', 'beneficiary' => 'قطاع الإذاعة', 'est_budget' => 14000000, 'est_duration_months' => 18, 'impact' => 'تغطية 95%', 'status' => 'approved', 'priority_score' => 78.5, 'is_demo' => 1, 'submitted_at' => $now, 'created_at' => $now]);

        // meeting
        $mt = DB::insert('meetings', ['project_id' => null, 'title' => 'الاجتماع الدوري لمكتب إدارة المشاريع', 'meeting_type' => 'pmo', 'meeting_date' => $d(-7) . ' 10:00:00', 'location' => 'قاعة الاجتماعات الرئيسية', 'agenda' => "1. استعراض حالة المشاريع\n2. المشاريع المتعثرة\n3. القرارات المطلوبة", 'minutes' => 'تم استعراض حالة المحفظة ومناقشة مشروع ترقية مركز البيانات.', 'status' => 'held', 'created_by' => $P['pmo'], 'created_at' => $now]);
        foreach (['pmo', 'pmo2', 'pm1', 'pm2', 'pm3'] as $k) DB::insert('meeting_attendees', ['meeting_id' => $mt, 'user_id' => $P[$k], 'attended' => 1]);
        DB::insert('meeting_actions', ['meeting_id' => $mt, 'action_type' => 'decision', 'description' => 'رفع طلب تغيير لتمديد مدة توريد مركز البيانات للجنة التوجيهية.', 'owner_id' => $P['pm2'], 'due_date' => $d(5), 'status' => 'open']);
        DB::insert('meeting_actions', ['meeting_id' => $mt, 'action_type' => 'action', 'description' => 'تحديث خطط جميع المشاريع قبل نهاية الشهر.', 'owner_id' => $P['pmo2'], 'due_date' => $d(10), 'status' => 'open']);

        // demo integration log (test mode — never counts)
        $int = (int) DB::val("SELECT id FROM integrations WHERE system_type = 'finance'");
        DB::update('integrations', ['endpoint_url' => 'https://erp.example.sa/api', 'status' => 'configured'], 'id = ?', [$int]);
        Integration::log($int, 'in', 'finance/costs (اختبار)', 3, 'success', 'Test payload received', ['sample' => true]);

        Progress::rollups();
        // demo reports (flagged demo – excluded from compliance)
        $_SESSION['uid'] = $P['pmo']; Auth::reset();
        foreach ([$pids['PRJ-2026-001'], $pids['PRJ-2026-003']] as $pid) {
            [$f, $t] = Reports::period('monthly', $d(-30));
            $data = Reports::project($pid, $f, $t, 'monthly');
            $rid = Reports::issue('project', $pid, 'monthly', $f, $t, Reports::autoNarrative($data));
            DB::update('reports', ['status' => 'approved', 'approved_at' => $now, 'is_demo' => 1], 'id = ?', [$rid]);
        }
        [$f, $t] = Reports::period('monthly');
        $rid = Reports::issue('milestones', null, 'monthly', $f, $t, ['include_demo' => 1]);
        DB::update('reports', ['is_demo' => 1, 'status' => 'approved', 'approved_at' => $now], 'id = ?', [$rid]);
        unset($_SESSION['uid']); Auth::reset();
        Settings::set('demo_loaded', '1');
    }

    /** Remove all demo data */
    public static function purgeDemo(): array
    {
        $pids = DB::col('SELECT id FROM projects WHERE is_demo = 1');
        $in = DB::in($pids);
        $n = count($pids);
        foreach (['milestones', 'deliverables', 'tasks', 'project_members', 'project_teams', 'project_units', 'project_objectives', 'project_charters', 'risks', 'issues', 'change_requests', 'budget_lines', 'contracts', 'costs', 'baselines', 'benefits', 'lessons', 'project_updates', 'raci'] as $t) {
            DB::q("DELETE FROM $t WHERE project_id IN ($in)");
        }
        DB::q("DELETE FROM task_dependencies WHERE task_id NOT IN (SELECT id FROM tasks)");
        DB::q("DELETE FROM task_comments WHERE task_id NOT IN (SELECT id FROM tasks)");
        DB::q("DELETE FROM approval_actions WHERE approval_id IN (SELECT id FROM approvals WHERE project_id IN ($in))");
        DB::q("DELETE FROM approvals WHERE project_id IN ($in)");
        DB::q("DELETE FROM progress_snapshots WHERE entity_type = 'project' AND entity_id IN ($in)");
        DB::q("DELETE FROM progress_snapshots WHERE entity_type IN ('milestone','deliverable','program','portfolio','org')");
        DB::q("DELETE FROM meeting_actions WHERE meeting_id IN (SELECT id FROM meetings WHERE project_id IN ($in) OR created_by IN (SELECT id FROM users WHERE is_demo = 1))");
        DB::q("DELETE FROM meeting_attendees WHERE meeting_id IN (SELECT id FROM meetings WHERE project_id IN ($in) OR created_by IN (SELECT id FROM users WHERE is_demo = 1))");
        DB::q("DELETE FROM meetings WHERE project_id IN ($in) OR created_by IN (SELECT id FROM users WHERE is_demo = 1)");
        DB::q("DELETE FROM documents WHERE project_id IN ($in)");
        DB::q('DELETE FROM reports WHERE is_demo = 1');
        DB::q('DELETE FROM project_requests WHERE is_demo = 1');
        DB::q("DELETE FROM projects WHERE id IN ($in)");
        DB::q('DELETE FROM programs WHERE is_demo = 1');
        DB::q('DELETE FROM portfolios WHERE is_demo = 1');
        DB::q('DELETE FROM user_roles WHERE user_id IN (SELECT id FROM users WHERE is_demo = 1)');
        DB::q('DELETE FROM notifications WHERE user_id IN (SELECT id FROM users WHERE is_demo = 1)');
        DB::q('DELETE FROM delegations WHERE user_id IN (SELECT id FROM users WHERE is_demo = 1) OR delegate_id IN (SELECT id FROM users WHERE is_demo = 1)');
        DB::q('UPDATE org_units SET manager_id = NULL WHERE manager_id IN (SELECT id FROM users WHERE is_demo = 1)');
        DB::q('DELETE FROM users WHERE is_demo = 1');
        DB::q("DELETE FROM org_units WHERE code LIKE 'D-%'");
        DB::q("DELETE FROM kpis WHERE objective_id IN (SELECT id FROM strategic_objectives WHERE external_ref LIKE 'STR-SO%')");
        DB::q("DELETE FROM strategic_objectives WHERE external_ref LIKE 'STR-SO%'");
        DB::q('DELETE FROM integration_logs WHERE is_test = 1');
        Settings::set('demo_loaded', '0');
        Cache::reset();
        return ['projects' => $n];
    }
}
