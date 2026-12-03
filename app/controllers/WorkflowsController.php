<?php
class WorkflowsController extends Controller
{
    public function index(): void
    {
        require_perm('workflows.manage');
        $flows = DB::all('SELECT * FROM approval_flows ORDER BY entity_type, priority DESC, id');
        $steps = []; foreach (DB::all('SELECT * FROM approval_flow_steps ORDER BY step_order, id') as $s) $steps[$s['flow_id']][] = $s;
        $tpls = DB::all('SELECT * FROM lifecycle_templates ORDER BY id');
        $phases = []; foreach (DB::all('SELECT * FROM lifecycle_phases ORDER BY sort, id') as $p) $phases[$p['template_id']][] = $p;
        $this->render('workflows/index', compact('flows', 'steps', 'tpls', 'phases') + ['title' => _t('مسارات الاعتماد ودورات الحياة', 'Workflows & lifecycles')]);
    }

    public function flow(): void
    {
        require_perm('workflows.manage');
        if (post('delete')) {
            $id = (int) post('delete');
            DB::delete('approval_flow_steps', 'flow_id = ?', [$id]); DB::delete('approval_flows', 'id = ?', [$id]);
            Audit::log('workflow.delete', 'flow', $id);
            redirect('workflows/index');
        }
        $d = $this->fields(['entity_type', 'name', 'unit_id', 'category_id', 'min_amount', 'max_amount', 'priority']);
        if (!$d['name'] || !in_array($d['entity_type'], Lang::enumKeys('entity_type'), true)) back();
        $d['is_active'] = post('is_active') ? 1 : 0; $d['priority'] = (int) $d['priority'];
        foreach (['min_amount', 'max_amount'] as $k) $d[$k] = $d[$k] === null ? null : (float) $d[$k];
        $id = reqi('id');
        if ($id) DB::update('approval_flows', $d, 'id = ?', [$id]); else $id = DB::insert('approval_flows', $d);
        Audit::log('workflow.save', 'flow', $id, $d);
        redirect('workflows/index');
    }

    public function step(): void
    {
        require_perm('workflows.manage');
        if (post('delete')) { DB::delete('approval_flow_steps', 'id = ?', [(int) post('delete')]); redirect('workflows/index'); }
        $d = $this->fields(['flow_id', 'step_order', 'name', 'approver_type', 'sla_days']);
        if (!in_array($d['approver_type'], Lang::enumKeys('approver_type'), true)) back();
        $d['approver_ref'] = match ($d['approver_type']) { 'user' => (string) post('ref_user'), 'role' => (string) post('ref_role'), 'project_role' => (string) post('ref_project_role'), default => '' };
        $d['step_order'] = max(1, (int) $d['step_order']); $d['sla_days'] = max(1, (int) $d['sla_days']);
        DB::insert('approval_flow_steps', $d);
        Audit::log('workflow.step', 'flow', (int) $d['flow_id'], $d);
        redirect('workflows/index');
    }

    public function phase(): void
    {
        require_perm('workflows.manage');
        if (post('delete')) {
            $id = (int) post('delete');
            if (DB::val('SELECT COUNT(*) FROM projects WHERE phase_id = ?', [$id])) { flash('error', _t('المرحلة مستخدمة في مشاريع', 'Phase in use')); back(); }
            DB::delete('lifecycle_phases', 'id = ?', [$id]); redirect('workflows/index');
        }
        if (post('template_name')) {
            $tid = DB::insert('lifecycle_templates', ['name_ar' => trim((string) post('template_name')), 'is_default' => 0]);
            Audit::log('lifecycle.template', 'lifecycle', $tid);
            redirect('workflows/index');
        }
        if (post('default_tpl')) { DB::q('UPDATE lifecycle_templates SET is_default = 0'); DB::update('lifecycle_templates', ['is_default' => 1], 'id = ?', [(int) post('default_tpl')]); redirect('workflows/index'); }
        $d = $this->fields(['template_id', 'sort', 'code', 'name_ar', 'name_en', 'gate_rule']);
        if (!$d['name_ar'] || !in_array($d['gate_rule'], Lang::enumKeys('gate_rule'), true)) back();
        $d['sort'] = (int) $d['sort'];
        DB::insert('lifecycle_phases', $d);
        Audit::log('lifecycle.phase', 'lifecycle', (int) $d['template_id'], $d);
        redirect('workflows/index');
    }
}
