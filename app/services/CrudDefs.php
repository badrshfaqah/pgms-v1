<?php
/**
 * Declarative definitions for simple entities rendered by the generic CRUD controller.
 * Field: [type, label_ar, label_en, opts...]  types: text, textarea, number, money, date, select:<enum>, lookup:<type>,
 * users, units, milestones, contracts, objectives, portfolios, programs, check, scale, color
 */
class CrudDefs
{
    public static function all(): array
    {
        $now = fn() => DB::now();
        return [
            'risks' => [
                'table' => 'risks', 'title' => ['سجل المخاطر', 'Risk register'], 'single' => ['خطر', 'Risk'], 'project' => true, 'tab' => 'risks',
                'perm_edit' => 'risks.manage', 'order' => "CASE WHEN status IN ('open','mitigating') THEN 0 ELSE 1 END, score DESC, id DESC",
                'fields' => [
                    'title' => ['text', 'عنوان الخطر', 'Risk title', 'req' => 1, 'full' => 1],
                    'description' => ['textarea', 'الوصف', 'Description', 'full' => 1],
                    'category_id' => ['lookup:risk_category', 'التصنيف', 'Category'],
                    'owner_id' => ['users', 'المسؤول عن المعالجة', 'Owner'],
                    'probability' => ['scale', 'الاحتمالية (1-5)', 'Probability (1-5)', 'req' => 1],
                    'impact' => ['scale', 'الأثر (1-5)', 'Impact (1-5)', 'req' => 1],
                    'response_strategy' => ['select:risk_strategy', 'استراتيجية الاستجابة', 'Response strategy'],
                    'status' => ['select:risk_status', 'الحالة', 'Status', 'req' => 1],
                    'response_plan' => ['textarea', 'خطة الاستجابة', 'Response plan', 'full' => 1],
                    'due_date' => ['date', 'موعد المعالجة', 'Due date'],
                ],
                'list' => ['title', 'category_id', 'probability', 'impact', 'score', 'owner_id', 'response_strategy', 'status'],
                'before' => function (&$row) { $row['score'] = (int) $row['probability'] * (int) $row['impact']; },
                'defaults' => ['created_by' => 'uid', 'created_at' => 'now', 'status' => 'open'],
            ],
            'issues' => [
                'table' => 'issues', 'title' => ['المشكلات والعوائق', 'Issues & blockers'], 'single' => ['مشكلة', 'Issue'], 'project' => true, 'tab' => 'risks',
                'perm_edit' => 'risks.manage', 'order' => "CASE WHEN status = 'resolved' THEN 1 ELSE 0 END, id DESC",
                'fields' => [
                    'title' => ['text', 'المشكلة', 'Issue', 'req' => 1, 'full' => 1],
                    'description' => ['textarea', 'الوصف', 'Description', 'full' => 1],
                    'priority' => ['select:priority', 'الأولوية', 'Priority', 'req' => 1],
                    'owner_id' => ['users', 'المسؤول', 'Owner'],
                    'status' => ['select:issue_status', 'الحالة', 'Status', 'req' => 1],
                    'escalated_to' => ['users', 'مُصعَّدة إلى', 'Escalated to'],
                    'due_date' => ['date', 'موعد الحل', 'Due date'],
                    'resolution' => ['textarea', 'الإجراء التصحيحي / الحل', 'Corrective action', 'full' => 1],
                ],
                'list' => ['title', 'priority', 'owner_id', 'status', 'escalated_to', 'due_date'],
                'defaults' => ['created_by' => 'uid', 'created_at' => 'now', 'status' => 'open'],
                'after' => function ($row, $id, $old) {
                    if (!empty($row['escalated_to']) && (int) ($old['escalated_to'] ?? 0) !== (int) $row['escalated_to']) {
                        Notifier::send((int) $row['escalated_to'], 'escalation', _t('تصعيد مشكلة: ', 'Escalated issue: ') . $row['title'], '', url('crud/view', ['e' => 'issues', 'id' => $id]));
                        DB::update('issues', ['status' => 'escalated'], 'id = ?', [$id]);
                    }
                },
            ],
            'changes' => [
                'table' => 'change_requests', 'title' => ['طلبات التغيير', 'Change requests'], 'single' => ['طلب تغيير', 'Change request'], 'project' => true, 'tab' => 'changes',
                'perm_edit' => 'changes.create', 'order' => 'id DESC', 'workflow' => 'change', 'editable_status' => ['draft', 'returned'],
                'fields' => [
                    'title' => ['text', 'عنوان التغيير', 'Title', 'req' => 1, 'full' => 1],
                    'change_type' => ['select:change_type', 'نوع التغيير', 'Change type', 'req' => 1],
                    'ref_no' => ['text', 'الرقم المرجعي', 'Reference', 'readonly' => 1],
                    'description' => ['textarea', 'وصف التغيير', 'Description', 'full' => 1, 'req' => 1],
                    'justification' => ['textarea', 'المبررات', 'Justification', 'full' => 1],
                    'impact_schedule_days' => ['number', 'الأثر على الجدول (أيام)', 'Schedule impact (days)'],
                    'impact_cost' => ['money', 'الأثر المالي (ر.س)', 'Cost impact (SAR)'],
                    'impact_description' => ['textarea', 'دراسة الأثر على النطاق والمخرجات والموارد', 'Impact analysis', 'full' => 1],
                    'status' => ['select:change_status', 'الحالة', 'Status', 'readonly' => 1],
                ],
                'list' => ['ref_no', 'title', 'change_type', 'impact_schedule_days', 'impact_cost', 'status', 'created_at'],
                'defaults' => ['requested_by' => 'uid', 'created_at' => 'now', 'status' => 'draft'],
                'before' => function (&$row, $old) { if (!$old) $row['ref_no'] = 'CR-' . str_pad((string) ((int) DB::val('SELECT COUNT(*) FROM change_requests WHERE project_id = ?', [$row['project_id']]) + 1), 3, '0', STR_PAD_LEFT); },
            ],
            'budget' => [
                'table' => 'budget_lines', 'title' => ['بنود الميزانية', 'Budget lines'], 'single' => ['بند ميزانية', 'Budget line'], 'project' => true, 'tab' => 'finance',
                'perm_view' => 'finance.view', 'perm_edit' => 'finance.manage', 'order' => 'id',
                'fields' => [
                    'category' => ['text', 'التصنيف (رأسمالي/تشغيلي...)', 'Category', 'req' => 1],
                    'description' => ['text', 'الوصف', 'Description'],
                    'estimated' => ['money', 'التقديرية', 'Estimated'],
                    'approved' => ['money', 'المعتمدة', 'Approved'],
                    'fiscal_year' => ['number', 'السنة المالية', 'Fiscal year'],
                ],
                'list' => ['category', 'description', 'estimated', 'approved', 'fiscal_year'],
            ],
            'contracts' => [
                'table' => 'contracts', 'title' => ['العقود والموردون', 'Contracts & vendors'], 'single' => ['عقد', 'Contract'], 'project' => true, 'tab' => 'finance',
                'perm_view' => 'finance.view', 'perm_edit' => 'finance.manage', 'order' => 'id',
                'fields' => [
                    'title' => ['text', 'موضوع العقد', 'Title', 'req' => 1, 'full' => 1],
                    'vendor' => ['text', 'المورد', 'Vendor', 'req' => 1],
                    'contract_no' => ['text', 'رقم العقد', 'Contract no.'],
                    'value' => ['money', 'قيمة العقد', 'Value'],
                    'status' => ['select:contract_status', 'الحالة', 'Status'],
                    'start_date' => ['date', 'البداية', 'Start'],
                    'end_date' => ['date', 'النهاية', 'End'],
                    'external_ref' => ['text', 'المرجع في نظام المشتريات', 'Procurement ref.'],
                ],
                'list' => ['contract_no', 'title', 'vendor', 'value', 'start_date', 'end_date', 'status'],
                'defaults' => ['status' => 'active'],
            ],
            'costs' => [
                'table' => 'costs', 'title' => ['الالتزامات والمصروفات والدفعات', 'Commitments, expenses & payments'], 'single' => ['حركة مالية', 'Financial entry'], 'project' => true, 'tab' => 'finance',
                'perm_view' => 'finance.view', 'perm_edit' => 'finance.manage', 'order' => 'cost_date DESC, id DESC',
                'fields' => [
                    'cost_type' => ['select:cost_type', 'النوع', 'Type', 'req' => 1],
                    'amount' => ['money', 'المبلغ', 'Amount', 'req' => 1],
                    'cost_date' => ['date', 'التاريخ', 'Date', 'req' => 1],
                    'contract_id' => ['contracts', 'العقد', 'Contract'],
                    'description' => ['text', 'البيان', 'Description', 'full' => 1],
                    'external_ref' => ['text', 'المرجع في النظام المالي', 'Finance ref.'],
                ],
                'list' => ['cost_date', 'cost_type', 'amount', 'contract_id', 'description', 'source'],
                'defaults' => ['source' => 'manual', 'created_at' => 'now'],
            ],
            'benefits' => [
                'table' => 'benefits', 'title' => ['المنافع والآثار المؤسسية', 'Benefits'], 'single' => ['منفعة', 'Benefit'], 'project' => true, 'tab' => 'closure',
                'perm_edit' => 'benefits.manage', 'order' => 'id',
                'fields' => [
                    'name' => ['text', 'المنفعة المستهدفة', 'Benefit', 'req' => 1, 'full' => 1],
                    'kpi' => ['text', 'مؤشر القياس', 'KPI'],
                    'baseline' => ['number', 'خط الأساس', 'Baseline'],
                    'target' => ['number', 'المستهدف', 'Target'],
                    'actual' => ['number', 'المتحقق', 'Actual'],
                    'measure_date' => ['date', 'تاريخ القياس', 'Measured on'],
                    'status' => ['select:benefit_status', 'الحالة', 'Status'],
                ],
                'list' => ['name', 'kpi', 'baseline', 'target', 'actual', 'measure_date', 'status'],
                'defaults' => ['status' => 'planned'],
            ],
            'lessons' => [
                'table' => 'lessons', 'title' => ['الدروس المستفادة', 'Lessons learned'], 'single' => ['درس مستفاد', 'Lesson'], 'project' => true, 'tab' => 'closure',
                'perm_edit' => 'benefits.manage', 'order' => 'id DESC',
                'fields' => [
                    'category' => ['text', 'المجال', 'Area'],
                    'description' => ['textarea', 'ما حدث', 'What happened', 'req' => 1, 'full' => 1],
                    'recommendation' => ['textarea', 'التوصية للمشاريع القادمة', 'Recommendation', 'full' => 1],
                ],
                'list' => ['category', 'description', 'recommendation', 'created_by'],
                'defaults' => ['created_by' => 'uid', 'created_at' => 'now'],
            ],
            // ---- global (non-project) ----
            'portfolios' => [
                'table' => 'portfolios', 'title' => ['المحافظ', 'Portfolios'], 'single' => ['محفظة', 'Portfolio'], 'perm_view' => 'portfolios.view', 'perm_edit' => 'portfolios.manage', 'order' => 'code', 'back' => 'portfolios/index',
                'fields' => ['code' => ['text', 'الرمز', 'Code'], 'name_ar' => ['text', 'الاسم بالعربية', 'Name (AR)', 'req' => 1], 'name_en' => ['text', 'الاسم بالإنجليزية', 'Name (EN)'], 'owner_id' => ['users', 'مالك المحفظة', 'Owner'], 'unit_id' => ['units', 'الجهة', 'Unit'], 'description' => ['textarea', 'الوصف', 'Description', 'full' => 1]],
                'list' => ['code', 'name_ar', 'owner_id', 'unit_id'], 'defaults' => ['created_at' => 'now'],
            ],
            'programs' => [
                'table' => 'programs', 'title' => ['البرامج', 'Programs'], 'single' => ['برنامج', 'Program'], 'perm_view' => 'portfolios.view', 'perm_edit' => 'portfolios.manage', 'order' => 'code', 'back' => 'portfolios/index',
                'fields' => ['code' => ['text', 'الرمز', 'Code'], 'name_ar' => ['text', 'الاسم بالعربية', 'Name (AR)', 'req' => 1], 'name_en' => ['text', 'الاسم بالإنجليزية', 'Name (EN)'], 'portfolio_id' => ['portfolios', 'المحفظة', 'Portfolio'], 'manager_id' => ['users', 'مدير البرنامج', 'Program manager'], 'description' => ['textarea', 'الوصف', 'Description', 'full' => 1]],
                'list' => ['code', 'name_ar', 'portfolio_id', 'manager_id'], 'defaults' => ['created_at' => 'now'],
            ],
            'objectives' => [
                'table' => 'strategic_objectives', 'title' => ['الأهداف الاستراتيجية', 'Strategic objectives'], 'single' => ['هدف استراتيجي', 'Objective'], 'perm_view' => 'portfolios.view', 'perm_edit' => 'strategy.manage', 'order' => 'code', 'back' => 'strategy/index',
                'fields' => ['code' => ['text', 'الرمز', 'Code'], 'name_ar' => ['text', 'الهدف بالعربية', 'Objective (AR)', 'req' => 1, 'full' => 1], 'name_en' => ['text', 'الهدف بالإنجليزية', 'Objective (EN)', 'full' => 1], 'parent_id' => ['objectives', 'الهدف الأعلى', 'Parent objective'], 'perspective' => ['text', 'المنظور', 'Perspective'], 'external_ref' => ['text', 'المعرّف في نظام الاستراتيجية', 'Strategy system ref.'], 'is_active' => ['check', 'فعّال', 'Active']],
                'list' => ['code', 'name_ar', 'perspective', 'external_ref', 'is_active'], 'defaults' => ['is_active' => 1],
            ],
            'kpis' => [
                'table' => 'kpis', 'title' => ['مؤشرات الأداء المؤسسي', 'Corporate KPIs'], 'single' => ['مؤشر', 'KPI'], 'perm_view' => 'portfolios.view', 'perm_edit' => 'strategy.manage', 'order' => 'objective_id, id', 'back' => 'strategy/index',
                'fields' => ['name' => ['text', 'المؤشر', 'KPI', 'req' => 1, 'full' => 1], 'objective_id' => ['objectives', 'الهدف الاستراتيجي', 'Objective'], 'unit' => ['text', 'وحدة القياس', 'Unit'], 'baseline' => ['number', 'خط الأساس', 'Baseline'], 'target' => ['number', 'المستهدف', 'Target'], 'actual' => ['number', 'الفعلي', 'Actual'], 'external_ref' => ['text', 'المعرّف الخارجي', 'External ref.']],
                'list' => ['name', 'objective_id', 'unit', 'baseline', 'target', 'actual'], 'defaults' => ['updated_at' => 'now'],
            ],
            'lookups' => [
                'table' => 'lookups', 'title' => ['التصنيفات والقوائم', 'Classifications & lists'], 'single' => ['عنصر', 'Item'], 'perm_view' => 'settings.manage', 'perm_edit' => 'settings.manage', 'order' => 'type, sort, id', 'back' => 'admin/settings', 'filter' => 'type',
                'fields' => ['type' => ['select:lookup_type', 'القائمة', 'List', 'req' => 1], 'name_ar' => ['text', 'الاسم بالعربية', 'Name (AR)', 'req' => 1], 'name_en' => ['text', 'الاسم بالإنجليزية', 'Name (EN)'], 'code' => ['text', 'الرمز', 'Code'], 'color' => ['color', 'اللون', 'Color'], 'sort' => ['number', 'الترتيب', 'Order'], 'is_active' => ['check', 'فعّال', 'Active']],
                'list' => ['type', 'name_ar', 'name_en', 'sort', 'is_active'], 'defaults' => ['is_active' => 1],
            ],
            'criteria' => [
                'table' => 'scoring_criteria', 'title' => ['معايير تقييم وترتيب أولويات الطلبات', 'Request scoring criteria'], 'single' => ['معيار', 'Criterion'], 'perm_view' => 'settings.manage', 'perm_edit' => 'workflows.manage', 'order' => 'id', 'back' => 'workflows/index',
                'fields' => ['name_ar' => ['text', 'المعيار بالعربية', 'Criterion (AR)', 'req' => 1, 'full' => 1], 'name_en' => ['text', 'المعيار بالإنجليزية', 'Criterion (EN)', 'full' => 1], 'weight' => ['number', 'الوزن %', 'Weight %', 'req' => 1], 'is_active' => ['check', 'فعّال', 'Active']],
                'list' => ['name_ar', 'weight', 'is_active'], 'defaults' => ['is_active' => 1],
            ],
            'unit_types' => [
                'table' => 'org_unit_types', 'title' => ['أنواع الوحدات التنظيمية', 'Org unit types'], 'single' => ['نوع', 'Type'], 'perm_view' => 'org.manage', 'perm_edit' => 'org.manage', 'order' => 'sort, id', 'back' => 'org/index',
                'fields' => ['code' => ['text', 'الرمز', 'Code', 'req' => 1], 'name_ar' => ['text', 'الاسم بالعربية', 'Name (AR)', 'req' => 1], 'name_en' => ['text', 'الاسم بالإنجليزية', 'Name (EN)'], 'sort' => ['number', 'الترتيب', 'Order']],
                'list' => ['code', 'name_ar', 'name_en', 'sort'],
            ],
        ];
    }

    public static function get(string $e): ?array { return self::all()[$e] ?? null; }

    public static function lookupTypes(): array
    {
        return ['project_category' => _t('تصنيفات المشاريع', 'Project categories'), 'risk_category' => _t('تصنيفات المخاطر', 'Risk categories'), 'doc_category' => _t('تصنيفات المستندات', 'Document categories')];
    }

    public static function options(string $type, ?int $pid = null): array
    {
        if (str_starts_with($type, 'select:')) {
            $g = substr($type, 7);
            return $g === 'lookup_type' ? self::lookupTypes() : enum_options($g);
        }
        if (str_starts_with($type, 'lookup:')) return lookup_options(substr($type, 7));
        switch ($type) {
            case 'users': return users_options();
            case 'units': return units_options();
            case 'scale': return [1 => '1', 2 => '2', 3 => '3', 4 => '4', 5 => '5'];
            case 'contracts': $o = []; foreach (DB::all('SELECT id, contract_no, title FROM contracts WHERE project_id = ?', [$pid]) as $r) $o[$r['id']] = trim($r['contract_no'] . ' – ' . $r['title']); return $o;
            case 'milestones': $o = []; foreach (DB::all('SELECT id, name FROM milestones WHERE project_id = ? ORDER BY sort, planned_date', [$pid]) as $r) $o[$r['id']] = $r['name']; return $o;
            case 'objectives': $o = []; foreach (DB::all('SELECT * FROM strategic_objectives ORDER BY code') as $r) $o[$r['id']] = trim($r['code'] . ' ' . ln($r)); return $o;
            case 'portfolios': $o = []; foreach (DB::all('SELECT * FROM portfolios ORDER BY code') as $r) $o[$r['id']] = ln($r); return $o;
            case 'programs': $o = []; foreach (DB::all('SELECT * FROM programs ORDER BY code') as $r) $o[$r['id']] = ln($r); return $o;
        }
        return [];
    }

    public static function display(array $f, $v, ?int $pid = null): string
    {
        $type = $f[0];
        if ($v === null || $v === '') return '<span class="muted">—</span>';
        if (str_starts_with($type, 'select:')) {
            $g = substr($type, 7);
            return $g === 'lookup_type' ? h(self::lookupTypes()[$v] ?? $v) : badge($g, $v);
        }
        switch ($type) {
            case 'users': return h(user_name((int) $v));
            case 'units': return h(unit_name((int) $v));
            case 'money': return h(fmt_money($v));
            case 'date': return h(fmt_date($v));
            case 'check': return $v ? '<span class="ok">✓</span>' : '<span class="no">✗</span>';
            case 'textarea': return nl2br(h(excerpt($v, 160)));
            case 'color': return '<span class="tag" style="background:' . h($v) . '">&nbsp;&nbsp;</span>';
        }
        if (str_starts_with($type, 'lookup:')) return h(lookup_name((int) $v));
        if (in_array($type, ['contracts', 'milestones', 'objectives', 'portfolios', 'programs'], true)) return h(self::options($type, $pid)[$v] ?? '—');
        return h($v);
    }
}
