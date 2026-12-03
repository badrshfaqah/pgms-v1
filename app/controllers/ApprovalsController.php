<?php
class ApprovalsController extends Controller
{
    public function index(): void
    {
        $tab = in_array(req('tab'), ['mine', 'submitted', 'done', 'all'], true) ? req('tab') : 'mine';
        $today = DB::today(); $u = uid();
        switch ($tab) {
            case 'submitted': $rows = DB::all('SELECT a.* FROM approvals a WHERE a.submitted_by = ? ORDER BY a.id DESC LIMIT 200', [$u]); break;
            case 'done': $rows = DB::all("SELECT DISTINCT a.* FROM approvals a JOIN approval_actions x ON x.approval_id = a.id WHERE x.acted_by = ? ORDER BY a.id DESC LIMIT 200", [$u]); break;
            case 'all': require_perm('approvals.override'); $rows = DB::all('SELECT a.* FROM approvals a ORDER BY CASE WHEN a.status = ? THEN 0 ELSE 1 END, a.id DESC LIMIT 300', ['pending']); break;
            default: $rows = DB::all("SELECT DISTINCT a.* FROM approvals a JOIN approval_actions x ON x.approval_id = a.id WHERE x.status = 'pending' AND (x.approver_id = ? OR x.approver_id IN (SELECT user_id FROM delegations WHERE delegate_id = ? AND is_active = 1 AND date_from <= ? AND date_to >= ?)) ORDER BY a.submitted_at", [$u, $u, $today, $today]);
        }
        $this->render('approvals/index', ['rows' => $rows, 'tab' => $tab, 'title' => _t('الاعتمادات', 'Approvals')]);
    }

    public function view(): void
    {
        $a = DB::row('SELECT * FROM approvals WHERE id = ?', [reqi('id')]);
        if (!$a) redirect('approvals/index');
        $acts = DB::all('SELECT * FROM approval_actions WHERE approval_id = ? ORDER BY step_order, id', [$a['id']]);
        $involved = (int) $a['submitted_by'] === uid() || array_filter($acts, fn($x) => (int) $x['approver_id'] === uid() || Workflow::canAct($x, uid()) || (int) $x['acted_by'] === uid());
        if (!$involved && !can('approvals.override') && !($a['project_id'] && can('projects.view', (int) $a['project_id']))) require_perm('__none__');
        $mine = array_values(array_filter($acts, fn($x) => Workflow::canAct($x, uid())));
        $link = Workflow::entityLink($a['entity_type'], (int) $a['entity_id'], (int) $a['project_id']);
        $summary = $this->summary($a);
        $this->render('approvals/view', ['a' => $a, 'acts' => $acts, 'mine' => $mine[0] ?? null, 'link' => $link, 'summary' => $summary, 'title' => $a['title']]);
    }

    private function summary(array $a): array
    {
        $id = (int) $a['entity_id'];
        switch ($a['entity_type']) {
            case 'request': $r = DB::row('SELECT * FROM project_requests WHERE id = ?', [$id]); return $r ? [_t('الجهة', 'Unit') => unit_name($r['unit_id']), _t('الميزانية التقديرية', 'Budget') => fmt_money($r['est_budget']), _t('المدة', 'Duration') => $r['est_duration_months'] . ' ' . _t('شهر', 'm'), _t('درجة الأولوية', 'Priority score') => fmt_num($r['priority_score'], 1), _t('الأهداف', 'Objectives') => $r['objectives']] : [];
            case 'deliverable': $d = DB::row('SELECT * FROM deliverables WHERE id = ?', [$id]); return $d ? [_t('المخرج', 'Deliverable') => $d['name'], _t('معايير القبول', 'Acceptance criteria') => $d['acceptance_criteria'], _t('تاريخ الاستحقاق', 'Due') => fmt_date($d['due_date']), _t('تاريخ التسليم', 'Delivered') => fmt_dt($d['delivered_at']), _t('مستندات التسليم', 'Documents') => (string) DB::val("SELECT COUNT(*) FROM documents WHERE entity_type = 'deliverable' AND entity_id = ?", [$id])] : [];
            case 'change': $c = DB::row('SELECT * FROM change_requests WHERE id = ?', [$id]); return $c ? [_t('النوع', 'Type') => st('change_type', (string) $c['change_type']), _t('الوصف', 'Description') => $c['description'], _t('الأثر على الجدول', 'Schedule impact') => $c['impact_schedule_days'] . ' ' . _t('يوم', 'days'), _t('الأثر المالي', 'Cost impact') => fmt_money($c['impact_cost']), _t('دراسة الأثر', 'Impact analysis') => $c['impact_description']] : [];
            case 'report': $r = DB::row('SELECT * FROM reports WHERE id = ?', [$id]); return $r ? [_t('التقرير', 'Report') => $r['title'], _t('الفترة', 'Period') => $r['period_start'] . ' → ' . $r['period_end']] : [];
        }
        if ($a['project_id']) { $p = DB::row('SELECT * FROM projects WHERE id = ?', [$a['project_id']]); return [_t('المشروع', 'Project') => $p['name_ar'], _t('الإنجاز الفعلي', 'Actual') => fmt_pct($p['progress_actual']), _t('الميزانية المعتمدة', 'Budget') => fmt_money($p['budget_approved'])]; }
        return [];
    }

    public function act(): void
    {
        $x = DB::row('SELECT * FROM approval_actions WHERE id = ?', [reqi('action_id')]);
        $decision = (string) post('decision');
        if (!$x || !Workflow::canAct($x, uid())) require_perm('__none__');
        if ($decision !== 'approved' && trim((string) post('comment')) === '') { flash('error', _t('يجب كتابة سبب الرفض أو الإعادة', 'A reason is required')); back(); }
        Workflow::act((int) $x['id'], $decision, trim((string) post('comment')));
        flash('success', _t('تم تسجيل القرار', 'Decision recorded'));
        redirect('approvals/view', ['id' => $x['approval_id']]);
    }

    public function cancel(): void
    {
        $a = DB::row('SELECT * FROM approvals WHERE id = ?', [reqi('id')]);
        if (!$a || $a['status'] !== 'pending' || ((int) $a['submitted_by'] !== uid() && !can('approvals.override'))) require_perm('__none__');
        Workflow::cancel((int) $a['id']);
        $map = ['request' => ['project_requests', 'draft'], 'charter' => ['project_charters', 'draft'], 'deliverable' => ['deliverables', 'in_progress'], 'change' => ['change_requests', 'draft'], 'report' => ['reports', 'draft']];
        if (isset($map[$a['entity_type']])) DB::update($map[$a['entity_type']][0], ['status' => $map[$a['entity_type']][1]], 'id = ?', [$a['entity_id']]);
        if ($a['entity_type'] === 'plan') DB::update('projects', ['plan_status' => 'draft'], 'id = ?', [$a['entity_id']]);
        flash('success', _t('تم سحب الطلب من الاعتماد', 'Approval withdrawn'));
        redirect('approvals/view', ['id' => $a['id']]);
    }
}
