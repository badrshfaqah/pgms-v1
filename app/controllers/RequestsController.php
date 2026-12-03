<?php
class RequestsController extends Controller
{
    const FIELDS = ['title', 'unit_id', 'category_id', 'objective_id', 'objectives', 'justification', 'scope', 'beneficiary', 'est_budget', 'est_duration_months', 'impact'];

    private function scopeWhere(): array
    {
        if (Perm::canGlobal('requests.view')) return ['1=1', []];
        $units = [];
        foreach (DB::all('SELECT ur.scope_id FROM user_roles ur JOIN role_permissions rp ON rp.role_id = ur.role_id WHERE ur.user_id = ? AND ur.scope_type = ? AND rp.perm = ?', [uid(), 'unit', 'requests.view']) as $g) $units = array_merge($units, Cache::unitSubtree((int) $g['scope_id']));
        $mgr = DB::col('SELECT id FROM org_units WHERE manager_id = ?', [uid()]);
        foreach ($mgr as $m) $units = array_merge($units, Cache::unitSubtree((int) $m));
        $w = '(r.requested_by = ?' . ($units ? ' OR r.unit_id IN (' . DB::in($units) . ')' : '') . ' OR r.id IN (SELECT a.entity_id FROM approvals a JOIN approval_actions x ON x.approval_id = a.id WHERE a.entity_type = \'request\' AND x.approver_id = ?))';
        return [$w, [uid(), uid()]];
    }

    private function load(): array
    {
        $r = DB::row('SELECT * FROM project_requests WHERE id = ?', [reqi('id')]);
        if (!$r) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        [$w, $a] = $this->scopeWhere();
        if (!DB::val("SELECT COUNT(*) FROM project_requests r WHERE r.id = ? AND $w", array_merge([$r['id']], $a))) require_perm('__none__');
        return $r;
    }

    public function index(): void
    {
        [$w, $a] = $this->scopeWhere();
        if ($s = req('status')) { $w .= ' AND r.status = ?'; $a[] = $s; }
        $order = req('sort') === 'score' ? 'r.priority_score DESC, r.id DESC' : 'r.id DESC';
        $rows = DB::all("SELECT r.* FROM project_requests r WHERE $w ORDER BY $order", $a);
        $this->render('requests/index', ['rows' => $rows, 'title' => _t('بوابة طلب المشاريع', 'Project request portal')]);
    }

    public function form(): void
    {
        $r = reqi('id') ? $this->load() : ['id' => 0, 'unit_id' => user()['unit_id'], 'status' => 'draft'];
        if ($r['id'] && ((int) $r['requested_by'] !== uid() || !in_array($r['status'], ['draft', 'returned'], true))) { flash('warning', _t('لا يمكن تعديل الطلب في حالته الحالية', 'Request cannot be edited now')); redirect('requests/view', ['id' => $r['id']]); }
        if (!$r['id']) require_perm('requests.create');
        $this->render('requests/form', ['r' => $r, 'title' => _t('طلب مشروع', 'Project request')]);
    }

    public function save(): void
    {
        $id = reqi('id');
        $old = $id ? $this->load() : null;
        if ($old && ((int) $old['requested_by'] !== uid() || !in_array($old['status'], ['draft', 'returned'], true))) back();
        if (!$old) require_perm('requests.create');
        $d = $this->fields(self::FIELDS);
        if (!$d['title'] || !$d['objectives'] || !$d['justification']) { flash('error', _t('العنوان والأهداف والمبررات مطلوبة', 'Title, objectives and justification are required')); back(); }
        $d['est_budget'] = (float) $d['est_budget']; $d['est_duration_months'] = (int) $d['est_duration_months'];
        if ($old) { DB::update('project_requests', $d + ['updated_at' => DB::now()], 'id = ?', [$id]); Audit::log('update', 'request', $id); }
        else {
            $ref = 'REQ-' . date('Y') . '-' . str_pad((string) ((int) DB::val('SELECT COUNT(*) FROM project_requests') + 1), 4, '0', STR_PAD_LEFT);
            $id = DB::insert('project_requests', $d + ['ref_no' => $ref, 'requested_by' => uid(), 'status' => 'draft', 'created_at' => DB::now(), 'updated_at' => DB::now()]);
            Audit::log('create', 'request', $id);
        }
        if (post('submit_now')) { $_POST['id'] = $id; $_GET['id'] = $id; $this->submit(); return; }
        flash('success', _t('تم حفظ الطلب كمسودة', 'Saved as draft'));
        redirect('requests/view', ['id' => $id]);
    }

    public function submit(): void
    {
        $r = $this->load();
        if ((int) $r['requested_by'] !== uid() || !in_array($r['status'], ['draft', 'returned'], true)) back();
        DB::update('project_requests', ['status' => 'under_review', 'submitted_at' => DB::now()], 'id = ?', [$r['id']]);
        $res = Workflow::start('request', (int) $r['id'], _t('طلب مشروع: ', 'Request: ') . $r['title'], ['unit_id' => $r['unit_id'], 'category_id' => $r['category_id'], 'amount' => $r['est_budget'], 'requester_id' => $r['requested_by']]);
        Audit::log('request.submit', 'request', $r['id']);
        flash('success', $res === 'approved' ? _t('تم اعتماد الطلب', 'Request approved') : _t('تم تقديم الطلب للمراجعة والاعتماد', 'Request submitted'));
        redirect('requests/view', ['id' => $r['id']]);
    }

    public function view(): void
    {
        $r = $this->load();
        $criteria = DB::all('SELECT * FROM scoring_criteria WHERE is_active = 1 ORDER BY id');
        $scores = DB::all('SELECT s.*, c.name_ar, c.name_en, c.weight FROM request_scores s JOIN scoring_criteria c ON c.id = s.criterion_id WHERE s.request_id = ? ORDER BY s.user_id, c.id', [$r['id']]);
        $mine = []; foreach ($scores as $s) if ((int) $s['user_id'] === uid()) $mine[$s['criterion_id']] = $s['score'];
        $appr = Workflow::current('request', (int) $r['id']);
        $this->render('requests/view', compact('r', 'criteria', 'scores', 'mine', 'appr') + ['title' => $r['title']]);
    }

    public function score(): void
    {
        $r = $this->load();
        require_perm('requests.review');
        DB::delete('request_scores', 'request_id = ? AND user_id = ?', [$r['id'], uid()]);
        foreach ((array) ($_POST['score'] ?? []) as $cid => $v) {
            $v = max(0, min(5, (int) $v));
            DB::insert('request_scores', ['request_id' => $r['id'], 'criterion_id' => (int) $cid, 'score' => $v, 'user_id' => uid(), 'created_at' => DB::now()]);
        }
        // priority score (0-100) = Σ weight × avg(score)/5 / Σ weight
        $sw = 0; $sv = 0;
        foreach (DB::all('SELECT c.id, c.weight, AVG(s.score) avg FROM scoring_criteria c JOIN request_scores s ON s.criterion_id = c.id WHERE s.request_id = ? AND c.is_active = 1 GROUP BY c.id, c.weight', [$r['id']]) as $c) { $sw += (float) $c['weight']; $sv += (float) $c['weight'] * (float) $c['avg'] / 5; }
        DB::update('project_requests', ['priority_score' => $sw > 0 ? round(100 * $sv / $sw, 2) : 0], 'id = ?', [$r['id']]);
        Audit::log('request.score', 'request', $r['id']);
        flash('success', _t('تم حفظ التقييم', 'Evaluation saved'));
        redirect('requests/view', ['id' => $r['id']]);
    }

    /** Convert an approved request to a project without re-entering data */
    public function convert(): void
    {
        $r = $this->load();
        require_perm('requests.review');
        if ($r['status'] !== 'approved') { flash('error', _t('يجب اعتماد الطلب أولًا', 'Request must be approved first')); back(); }
        $tpl = (int) DB::val('SELECT id FROM lifecycle_templates WHERE is_default = 1');
        $start = DB::today();
        $end = date('Y-m-d', strtotime('+' . max(1, (int) $r['est_duration_months']) . ' months'));
        $mgr = (int) post('manager_id') ?: uid();
        $code = 'PRJ-' . date('Y') . '-' . str_pad((string) ((int) DB::val('SELECT COUNT(*) FROM projects') + 1), 3, '0', STR_PAD_LEFT);
        $pid = DB::insert('projects', ['code' => $code, 'name_ar' => $r['title'], 'description' => $r['justification'], 'category_id' => $r['category_id'], 'owner_unit_id' => $r['unit_id'], 'manager_id' => $mgr, 'owner_id' => $r['requested_by'], 'sponsor_id' => (int) post('sponsor_id') ?: null,
            'template_id' => $tpl, 'phase_id' => DB::val("SELECT id FROM lifecycle_phases WHERE template_id = ? AND code = 'initiation'", [$tpl]), 'status' => 'planning', 'priority' => $r['priority_score'] >= 75 ? 'high' : 'medium', 'start_date' => $start, 'end_date' => $end,
            'budget_estimated' => $r['est_budget'], 'budget_approved' => 0, 'progress_method' => 'milestones', 'weight' => 1, 'plan_status' => 'draft', 'request_id' => $r['id'], 'is_demo' => $r['is_demo'], 'created_by' => uid(), 'created_at' => DB::now(), 'updated_at' => DB::now(), 'last_update_at' => DB::now()]);
        DB::insert('project_charters', ['project_id' => $pid, 'objectives' => $r['objectives'], 'scope' => $r['scope'], 'stakeholders' => $r['beneficiary'], 'success_criteria' => $r['impact'], 'budget_note' => _t('الميزانية التقديرية: ', 'Estimated budget: ') . fmt_money($r['est_budget']), 'status' => 'draft', 'updated_at' => DB::now()]);
        if ($r['objective_id']) DB::insert('project_objectives', ['project_id' => $pid, 'objective_id' => $r['objective_id'], 'contribution' => 100]);
        ProjectsController::syncKeyMembers($pid);
        DB::update('project_requests', ['status' => 'converted', 'project_id' => $pid], 'id = ?', [$r['id']]);
        Audit::log('request.convert', 'request', $r['id'], ['project' => $pid]);
        Notifier::send($mgr, 'project', _t('تم تعيينك مديرًا لمشروع: ', 'You are PM of: ') . $r['title'], '', url('projects/view', ['id' => $pid]));
        Perm::reset();
        flash('success', _t('تم تحويل الطلب إلى مشروع رسمي', 'Request converted to a project'));
        redirect('projects/view', ['id' => $pid]);
    }

    public function delete(): void
    {
        $r = $this->load();
        if ((int) $r['requested_by'] !== uid() || $r['status'] !== 'draft') back();
        DB::delete('project_requests', 'id = ?', [$r['id']]);
        Audit::log('delete', 'request', $r['id']);
        redirect('requests/index');
    }
}
