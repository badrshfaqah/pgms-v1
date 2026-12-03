<?php
class ProjectsController extends Controller
{
    const FIELDS = ['code', 'name_ar', 'name_en', 'description', 'parent_id', 'program_id', 'portfolio_id', 'category_id', 'owner_unit_id', 'sponsor_id', 'owner_id', 'manager_id', 'template_id', 'status', 'priority', 'start_date', 'end_date', 'budget_estimated', 'budget_approved', 'progress_method', 'weight'];

    public function index(): void
    {
        require_perm('projects.view');
        $w = [Perm::projectFilter('p')]; $a = [];
        if ($q = trim((string) req('q', ''))) { $w[] = '(p.name_ar LIKE ? OR p.name_en LIKE ? OR p.code LIKE ?)'; array_push($a, "%$q%", "%$q%", "%$q%"); }
        foreach (['status', 'health', 'category_id', 'program_id', 'portfolio_id'] as $f) { if (($v = req($f)) !== null && $v !== '') { $w[] = "p.$f = ?"; $a[] = $v; } }
        if ($u = reqi('unit_id')) { $w[] = 'p.owner_unit_id IN (' . DB::in(Cache::unitSubtree($u)) . ')'; }
        if (req('mine')) { $w[] = '(p.manager_id = ? OR p.id IN (SELECT project_id FROM project_members WHERE user_id = ?))'; array_push($a, uid(), uid()); }
        if (!req('status') && !req('all')) $w[] = "p.status <> 'cancelled'";
        $rows = DB::all('SELECT p.* FROM projects p WHERE ' . implode(' AND ', $w) . ' ORDER BY p.code', $a);
        $agg = Progress::aggregate($rows);
        $this->render('projects/index', ['rows' => $rows, 'agg' => $agg, 'title' => _t('المشاريع', 'Projects')]);
    }

    public function form(): void
    {
        $p = reqi('id') ? $this->project(reqi('id'), 'projects.edit') : null;
        if (!$p) {
            require_perm('projects.create');
            $p = ['id' => 0, 'status' => 'planning', 'priority' => 'medium', 'progress_method' => 'milestones', 'weight' => 1, 'manager_id' => uid(), 'owner_unit_id' => user()['unit_id'], 'parent_id' => reqi('parent_id') ?: null, 'program_id' => reqi('program_id') ?: null, 'template_id' => DB::val('SELECT id FROM lifecycle_templates WHERE is_default = 1')];
            if ($pp = $p['parent_id'] ? DB::row('SELECT * FROM projects WHERE id = ?', [$p['parent_id']]) : null) { $p['program_id'] = $pp['program_id']; $p['portfolio_id'] = $pp['portfolio_id']; $p['owner_unit_id'] = $pp['owner_unit_id']; }
        }
        $units = DB::col('SELECT unit_id FROM project_units WHERE project_id = ?', [(int) $p['id']]);
        $objs = DB::col('SELECT objective_id FROM project_objectives WHERE project_id = ?', [(int) $p['id']]);
        $this->render('projects/form', ['p' => $p, 'units' => $units, 'objs' => $objs, 'title' => $p['id'] ? _t('تعديل مشروع', 'Edit project') : _t('مشروع جديد', 'New project')]);
    }

    public function save(): void
    {
        $id = reqi('id');
        if ($id) $old = $this->project($id, 'projects.edit'); else { require_perm('projects.create'); $old = null; }
        $d = $this->fields(self::FIELDS);
        if (!$d['name_ar'] || !$d['start_date'] || !$d['end_date'] || $d['end_date'] < $d['start_date']) {
            flash('error', _t('الاسم وتاريخا البداية والنهاية مطلوبة (والنهاية بعد البداية)', 'Name and valid dates are required'));
            back();
        }
        if (!in_array($d['status'], Lang::enumKeys('project_status'), true)) $d['status'] = 'planning';
        if (!in_array($d['priority'], Lang::enumKeys('priority'), true)) $d['priority'] = 'medium';
        if (!in_array($d['progress_method'], ['milestones', 'tasks'], true)) $d['progress_method'] = 'milestones';
        foreach (['budget_estimated', 'budget_approved', 'weight'] as $k) $d[$k] = (float) ($d[$k] ?? 0);
        if ($d['weight'] <= 0) $d['weight'] = 1;
        if ($d['program_id'] && !$d['portfolio_id']) $d['portfolio_id'] = DB::val('SELECT portfolio_id FROM programs WHERE id = ?', [$d['program_id']]);
        if ($id && (int) $d['parent_id'] === $id) $d['parent_id'] = null;
        // when not allowed to change key governance fields, keep old
        if ($old && !can('members.manage', $id)) { foreach (['manager_id', 'sponsor_id', 'owner_id'] as $k) $d[$k] = $old[$k]; }
        if ($old && $old['status'] !== $d['status'] && in_array($d['status'], ['closed'], true)) $d['status'] = $old['status']; // closure goes through workflow

        if ($old) {
            DB::update('projects', $d + ['updated_at' => DB::now()], 'id = ?', [$id]);
            Audit::log('project.update', 'project', $id, array_diff_assoc(array_map('strval', $d), array_map('strval', array_intersect_key($old, $d))));
        } else {
            if (!$d['code']) $d['code'] = 'PRJ-' . date('Y') . '-' . str_pad((string) ((int) DB::val('SELECT COUNT(*) FROM projects') + 1), 3, '0', STR_PAD_LEFT);
            $phase = DB::val("SELECT id FROM lifecycle_phases WHERE template_id = ? AND code IN ('initiation') ORDER BY sort LIMIT 1", [$d['template_id']]) ?: DB::val('SELECT id FROM lifecycle_phases WHERE template_id = ? ORDER BY sort LIMIT 1', [$d['template_id']]);
            $id = DB::insert('projects', $d + ['phase_id' => $phase ?: null, 'created_by' => uid(), 'created_at' => DB::now(), 'updated_at' => DB::now(), 'last_update_at' => DB::now(), 'plan_status' => 'draft']);
            DB::insert('project_charters', ['project_id' => $id, 'status' => 'draft', 'updated_at' => DB::now()]);
            Audit::log('project.create', 'project', $id, ['code' => $d['code']]);
        }
        self::syncKeyMembers($id);
        DB::delete('project_units', 'project_id = ?', [$id]);
        foreach ((array) ($_POST['units'] ?? []) as $u) if ((int) $u) DB::insert('project_units', ['project_id' => $id, 'unit_id' => (int) $u]);
        DB::delete('project_objectives', 'project_id = ?', [$id]);
        foreach ((array) ($_POST['objectives'] ?? []) as $o) if ((int) $o) DB::insert('project_objectives', ['project_id' => $id, 'objective_id' => (int) $o, 'contribution' => 100]);
        Perm::reset();
        Progress::touch($id);
        flash('success', _t('تم حفظ المشروع', 'Project saved'));
        redirect('projects/view', ['id' => $id]);
    }

    /** Keep manager / sponsor / owner as project members with matching roles */
    public static function syncKeyMembers(int $pid): void
    {
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
        foreach (['manager_id' => 'project_manager', 'sponsor_id' => 'project_sponsor', 'owner_id' => 'project_owner'] as $col => $code) {
            $rid = (int) DB::val('SELECT id FROM roles WHERE code = ?', [$code]);
            if (!$rid) continue;
            $cur = DB::col('SELECT user_id FROM project_members WHERE project_id = ? AND role_id = ?', [$pid, $rid]);
            foreach ($cur as $u) if ((int) $u !== (int) $p[$col]) { DB::delete('project_members', 'project_id = ? AND role_id = ? AND user_id = ?', [$pid, $rid, $u]); Audit::log('member.remove', 'project', $pid, ['user' => $u, 'role' => $code]); }
            if ($p[$col] && !in_array((string) $p[$col], array_map('strval', $cur), true)) {
                DB::insert('project_members', ['project_id' => $pid, 'user_id' => $p[$col], 'role_id' => $rid, 'allocation' => 100, 'created_at' => DB::now()]);
                Audit::log('member.add', 'project', $pid, ['user' => $p[$col], 'role' => $code]);
            }
        }
    }

    public function view(): void
    {
        $p = $this->project(reqi('id'));
        Progress::recalcProject((int) $p['id']);
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$p['id']]);
        $ms = DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date', [$p['id']]);
        $dl = DB::all("SELECT * FROM deliverables WHERE project_id = ? AND status <> 'accepted' ORDER BY due_date LIMIT 8", [$p['id']]);
        $risks = DB::all("SELECT * FROM risks WHERE project_id = ? AND status IN ('open','mitigating') ORDER BY score DESC LIMIT 5", [$p['id']]);
        $issues = DB::all("SELECT * FROM issues WHERE project_id = ? AND status <> 'resolved' ORDER BY id DESC LIMIT 5", [$p['id']]);
        $updates = DB::all('SELECT * FROM project_updates WHERE project_id = ? ORDER BY id DESC LIMIT 6', [$p['id']]);
        $series = Progress::series('project', (int) $p['id'], 180);
        $sub = DB::all('SELECT * FROM projects WHERE parent_id = ? ORDER BY code', [$p['id']]);
        $taskStats = DB::row("SELECT COUNT(*) n, SUM(CASE WHEN status = 'done' THEN 1 ELSE 0 END) done, SUM(CASE WHEN status <> 'done' AND end_date < ? THEN 1 ELSE 0 END) late, SUM(CASE WHEN status = 'blocked' THEN 1 ELSE 0 END) blocked FROM tasks WHERE project_id = ? AND id NOT IN (SELECT parent_id FROM tasks WHERE parent_id IS NOT NULL AND project_id = ?)", [DB::today(), $p['id'], $p['id']]);
        $fin = Reports::finance((int) $p['id']);
        $next = Lifecycle::next($p);
        $objectives = DB::all('SELECT o.* FROM project_objectives po JOIN strategic_objectives o ON o.id = po.objective_id WHERE po.project_id = ?', [$p['id']]);
        $pendingAppr = DB::all("SELECT * FROM approvals WHERE project_id = ? AND status = 'pending'", [$p['id']]);
        $this->render('projects/view', compact('p', 'ms', 'dl', 'risks', 'issues', 'updates', 'series', 'sub', 'taskStats', 'fin', 'next', 'objectives', 'pendingAppr') + ['tab' => 'overview', 'title' => ln($p)]);
    }

    public function update(): void
    {
        $p = $this->project(reqi('id'), 'status.update');
        $note = trim((string) post('status_note'));
        if ($note === '') back();
        $h = in_array(post('health'), ['green', 'amber', 'red'], true) ? post('health') : $p['health'];
        DB::insert('project_updates', ['project_id' => $p['id'], 'user_id' => uid(), 'health' => $h, 'status_note' => $note, 'created_at' => DB::now()]);
        Audit::log('project.status_update', 'project', $p['id']);
        Progress::touch((int) $p['id']);
        flash('success', _t('تم نشر التحديث', 'Update posted'));
        redirect('projects/view', ['id' => $p['id']]);
    }

    public function phase(): void
    {
        $p = $this->project(reqi('id'), 'projects.edit');
        $force = post('force') && can('approvals.override');
        if (Lifecycle::advance((int) $p['id'], (bool) $force)) flash('success', _t('تم الانتقال للمرحلة التالية', 'Moved to next phase'));
        else { $n = Lifecycle::next($p); flash('error', _t('لم يتحقق شرط الانتقال: ', 'Gate condition not met: ') . ($n ? st('gate_rule', $n['gate_rule']) : '')); }
        redirect('projects/view', ['id' => $p['id']]);
    }

    public function delete(): void
    {
        $p = $this->project(reqi('id'), 'projects.delete');
        if (DB::val('SELECT COUNT(*) FROM projects WHERE parent_id = ?', [$p['id']])) { flash('error', _t('لا يمكن حذف مشروع له مشاريع فرعية', 'Project has sub-projects')); back(); }
        $pid = (int) $p['id'];
        foreach (['milestones', 'deliverables', 'tasks', 'project_members', 'project_teams', 'project_units', 'project_objectives', 'project_charters', 'risks', 'issues', 'change_requests', 'budget_lines', 'contracts', 'costs', 'baselines', 'benefits', 'lessons', 'project_updates', 'raci', 'documents'] as $t) DB::delete($t, 'project_id = ?', [$pid]);
        DB::q("DELETE FROM approval_actions WHERE approval_id IN (SELECT id FROM approvals WHERE project_id = ?)", [$pid]);
        DB::delete('approvals', 'project_id = ?', [$pid]);
        DB::delete('projects', 'id = ?', [$pid]);
        Audit::log('project.delete', 'project', $pid, ['code' => $p['code'], 'name' => $p['name_ar']]);
        flash('success', _t('تم حذف المشروع', 'Project deleted'));
        redirect('projects/index');
    }

    /* ---------------- Charter ---------------- */
    public function charter(): void
    {
        $p = $this->project(reqi('id'));
        $c = DB::row('SELECT * FROM project_charters WHERE project_id = ?', [$p['id']]);
        if (!$c) { $cid = DB::insert('project_charters', ['project_id' => $p['id'], 'status' => 'draft', 'updated_at' => DB::now()]); $c = DB::row('SELECT * FROM project_charters WHERE id = ?', [$cid]); }
        $appr = Workflow::current('charter', (int) $c['id']);
        $edit = can('projects.edit', (int) $p['id']) && in_array($c['status'], ['draft', 'returned', 'rejected', 'approved'], true) && req('edit');
        $this->render('projects/charter', ['p' => $p, 'c' => $c, 'appr' => $appr, 'edit' => $edit, 'tab' => 'charter', 'title' => _t('ميثاق المشروع', 'Project charter')]);
    }

    public function charterSave(): void
    {
        $p = $this->project(reqi('id'), 'projects.edit');
        $c = DB::row('SELECT * FROM project_charters WHERE project_id = ?', [$p['id']]);
        if (in_array($c['status'], ['submitted'], true)) back();
        $d = $this->fields(['objectives', 'scope', 'out_of_scope', 'stakeholders', 'deliverables_summary', 'success_criteria', 'assumptions', 'constraints_text', 'budget_note']);
        $upd = $d + ['updated_at' => DB::now()];
        if ($c['status'] === 'approved') { $upd['status'] = 'draft'; $upd['version'] = (int) $c['version'] + 1; }
        DB::update('project_charters', $upd, 'id = ?', [$c['id']]);
        Audit::log('charter.update', 'project', $p['id'], ['version' => $upd['version'] ?? $c['version']]);
        Progress::touch((int) $p['id']);
        flash('success', _t('تم حفظ الميثاق', 'Charter saved'));
        redirect('projects/charter', ['id' => $p['id']]);
    }

    public function charterSubmit(): void
    {
        $p = $this->project(reqi('id'), 'projects.edit');
        $c = DB::row('SELECT * FROM project_charters WHERE project_id = ?', [$p['id']]);
        if (!$c['objectives'] || !$c['scope']) { flash('error', _t('أكمل الأهداف والنطاق قبل الإرسال', 'Complete objectives and scope first')); back(); }
        DB::update('project_charters', ['status' => 'submitted'], 'id = ?', [$c['id']]);
        $r = Workflow::start('charter', (int) $c['id'], _t('ميثاق مشروع: ', 'Charter: ') . $p['name_ar'], ['project_id' => $p['id'], 'unit_id' => $p['owner_unit_id'], 'category_id' => $p['category_id'], 'amount' => $p['budget_approved']]);
        flash('success', $r === 'approved' ? _t('تم اعتماد الميثاق', 'Charter approved') : _t('تم إرسال الميثاق للاعتماد', 'Charter submitted'));
        redirect('projects/charter', ['id' => $p['id']]);
    }

    /* ---------------- Plan / WBS / Gantt / Baseline ---------------- */
    public function plan(): void
    {
        $p = $this->project(reqi('id'));
        Progress::recalcProject((int) $p['id']);
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$p['id']]);
        $tasks = DB::all('SELECT * FROM tasks WHERE project_id = ? ORDER BY sort, id', [$p['id']]);
        $ms = DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date', [$p['id']]);
        $deps = DB::all('SELECT d.* FROM task_dependencies d JOIN tasks t ON t.id = d.task_id WHERE t.project_id = ?', [$p['id']]);
        $bl = Baseline::current((int) $p['id']);
        $bls = DB::all('SELECT id, version, name, created_at, created_by, is_current FROM baselines WHERE project_id = ? ORDER BY version DESC', [$p['id']]);
        $appr = Workflow::current('plan', (int) $p['id']);
        $this->render('projects/plan', compact('p', 'tasks', 'ms', 'deps', 'bl', 'bls', 'appr') + ['tab' => 'plan', 'title' => _t('خطة المشروع', 'Project plan')]);
    }

    public function planSubmit(): void
    {
        $p = $this->project(reqi('id'), 'plan.edit');
        if (!DB::val('SELECT COUNT(*) FROM milestones WHERE project_id = ?', [$p['id']]) && !DB::val('SELECT COUNT(*) FROM tasks WHERE project_id = ?', [$p['id']])) { flash('error', _t('الخطة فارغة', 'Plan is empty')); back(); }
        DB::update('projects', ['plan_status' => 'submitted'], 'id = ?', [$p['id']]);
        $r = Workflow::start('plan', (int) $p['id'], _t('خطة وجدول المشروع: ', 'Plan: ') . $p['name_ar'], ['project_id' => $p['id'], 'unit_id' => $p['owner_unit_id'], 'category_id' => $p['category_id'], 'amount' => $p['budget_approved']]);
        flash('success', $r === 'approved' ? _t('تم اعتماد الخطة', 'Plan approved') : _t('تم إرسال الخطة للاعتماد', 'Plan submitted'));
        redirect('projects/plan', ['id' => $p['id']]);
    }

    public function baseline(): void
    {
        $p = $this->project(reqi('id'), 'plan.baseline');
        Baseline::create((int) $p['id'], trim((string) post('name')) ?: '');
        flash('success', _t('تم حفظ خط أساسي جديد', 'New baseline saved'));
        redirect('projects/plan', ['id' => $p['id']]);
    }

    /* ---------------- Milestones & deliverables ---------------- */
    public function milestones(): void
    {
        $p = $this->project(reqi('id'));
        Progress::recalcProject((int) $p['id']);
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$p['id']]);
        $ms = DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date, id', [$p['id']]);
        $dl = DB::all('SELECT * FROM deliverables WHERE project_id = ? ORDER BY sort, due_date, id', [$p['id']]);
        $byMs = [];
        foreach ($dl as $d) $byMs[(int) $d['milestone_id']][] = $d;
        $this->render('projects/milestones', ['p' => $p, 'ms' => $ms, 'byMs' => $byMs, 'tab' => 'milestones', 'title' => _t('المعالم والمخرجات', 'Milestones & deliverables')]);
    }

    /* ---------------- Team, RACI & permissions ---------------- */
    public function team(): void
    {
        $p = $this->project(reqi('id'));
        $members = DB::all('SELECT m.*, r.name_ar rname_ar, r.name_en rname_en, r.code rcode, u.unit_id, u.job_title FROM project_members m JOIN roles r ON r.id = m.role_id JOIN users u ON u.id = m.user_id WHERE m.project_id = ? ORDER BY r.sort, r.id, m.id', [$p['id']]);
        $teams = DB::all('SELECT * FROM project_teams WHERE project_id = ?', [$p['id']]);
        $roles = DB::all("SELECT * FROM roles WHERE scope_level = 'project' ORDER BY id");
        $items = array_merge(
            array_map(fn($x) => ['type' => 'milestone', 'id' => $x['id'], 'name' => $x['name']], DB::all('SELECT id, name FROM milestones WHERE project_id = ? ORDER BY sort, planned_date', [$p['id']])),
            array_map(fn($x) => ['type' => 'deliverable', 'id' => $x['id'], 'name' => $x['name']], DB::all('SELECT id, name FROM deliverables WHERE project_id = ? ORDER BY milestone_id, sort', [$p['id']]))
        );
        $raci = [];
        foreach (DB::all('SELECT * FROM raci WHERE project_id = ?', [$p['id']]) as $r) $raci[$r['item_type'] . ':' . $r['item_id']][$r['user_id']] = $r['letter'];
        $workload = DB::all("SELECT assignee_id, COUNT(*) n, SUM(CASE WHEN status <> 'done' THEN 1 ELSE 0 END) open, SUM(CASE WHEN status <> 'done' AND end_date < ? THEN 1 ELSE 0 END) late, SUM(CASE WHEN status <> 'done' THEN est_hours ELSE 0 END) hrs FROM tasks WHERE project_id = ? AND assignee_id IS NOT NULL GROUP BY assignee_id", [DB::today(), $p['id']]);
        $showPerms = req('perms') !== null;
        $eff = [];
        if ($showPerms) { foreach (array_unique(array_column($members, 'user_id')) as $uid) $eff[$uid] = Perm::effectiveFor((int) $uid, (int) $p['id']); }
        $this->render('projects/team', compact('p', 'members', 'teams', 'roles', 'items', 'raci', 'workload', 'showPerms', 'eff') + ['tab' => 'team', 'title' => _t('فريق المشروع', 'Project team')]);
    }

    public function memberSave(): void
    {
        $p = $this->project(reqi('id'), 'members.manage');
        if (post('remove')) {
            $m = DB::row('SELECT * FROM project_members WHERE id = ? AND project_id = ?', [(int) post('remove'), $p['id']]);
            if ($m) { DB::delete('project_members', 'id = ?', [$m['id']]); Audit::log('member.remove', 'project', $p['id'], ['user' => $m['user_id'], 'role' => $m['role_id']]); }
        } else {
            $uid = (int) post('user_id'); $rid = (int) post('role_id');
            if ($uid && $rid && DB::val("SELECT COUNT(*) FROM roles WHERE id = ? AND scope_level = 'project'", [$rid])) {
                if (!DB::val('SELECT COUNT(*) FROM project_members WHERE project_id = ? AND user_id = ? AND role_id = ?', [$p['id'], $uid, $rid])) {
                    DB::insert('project_members', ['project_id' => $p['id'], 'user_id' => $uid, 'role_id' => $rid, 'team_id' => (int) post('team_id') ?: null, 'allocation' => max(0, min(100, (int) post('allocation', 100))), 'created_at' => DB::now()]);
                    Audit::log('member.add', 'project', $p['id'], ['user' => $uid, 'role' => $rid]);
                    Notifier::send($uid, 'member', _t('تمت إضافتك إلى فريق مشروع: ', 'Added to project team: ') . $p['name_ar'], '', url('projects/view', ['id' => $p['id']]));
                }
            }
        }
        Perm::reset();
        flash('success', _t('تم تحديث الفريق', 'Team updated'));
        redirect('projects/team', ['id' => $p['id']]);
    }

    public function teamSave(): void
    {
        $p = $this->project(reqi('id'), 'members.manage');
        if (post('delete')) { DB::delete('project_teams', 'id = ? AND project_id = ?', [(int) post('delete'), $p['id']]); DB::q('UPDATE project_members SET team_id = NULL WHERE team_id = ?', [(int) post('delete')]); }
        elseif (trim((string) post('name'))) DB::insert('project_teams', ['project_id' => $p['id'], 'name' => trim((string) post('name')), 'lead_id' => (int) post('lead_id') ?: null, 'unit_id' => (int) post('unit_id') ?: null]);
        redirect('projects/team', ['id' => $p['id']]);
    }

    public function raciSave(): void
    {
        $p = $this->project(reqi('id'), 'members.manage');
        DB::delete('raci', 'project_id = ?', [$p['id']]);
        foreach ((array) ($_POST['raci'] ?? []) as $key => $users) {
            [$type, $iid] = array_pad(explode(':', (string) $key), 2, 0);
            if (!in_array($type, ['milestone', 'deliverable'], true)) continue;
            foreach ((array) $users as $u => $l) if (in_array($l, ['R', 'A', 'C', 'I'], true)) DB::insert('raci', ['project_id' => $p['id'], 'item_type' => $type, 'item_id' => (int) $iid, 'user_id' => (int) $u, 'letter' => $l]);
        }
        Audit::log('raci.update', 'project', $p['id']);
        flash('success', _t('تم حفظ مصفوفة RACI', 'RACI saved'));
        redirect('projects/team', ['id' => $p['id']]);
    }

    /* ---------------- Finance ---------------- */
    public function finance(): void
    {
        $p = $this->project(reqi('id'), 'finance.view');
        $fin = Reports::finance((int) $p['id']);
        $budget = DB::all('SELECT * FROM budget_lines WHERE project_id = ?', [$p['id']]);
        $contracts = DB::all('SELECT * FROM contracts WHERE project_id = ?', [$p['id']]);
        $costs = DB::all('SELECT * FROM costs WHERE project_id = ? ORDER BY cost_date DESC LIMIT 50', [$p['id']]);
        $monthly = DB::all("SELECT substr(cost_date,1,7) m, SUM(CASE WHEN cost_type IN ('expense','payment') THEN amount ELSE 0 END) ac FROM costs WHERE project_id = ? AND cost_date IS NOT NULL GROUP BY substr(cost_date,1,7) ORDER BY m", [$p['id']]);
        $this->render('projects/finance', compact('p', 'fin', 'budget', 'contracts', 'costs', 'monthly') + ['tab' => 'finance', 'title' => _t('الإدارة المالية', 'Finance')]);
    }

    /* ---------------- Closure & benefits ---------------- */
    public function closure(): void
    {
        $p = $this->project(reqi('id'));
        $checks = [
            [_t('قبول جميع المخرجات من الجهات المستفيدة', 'All deliverables accepted'), Lifecycle::gateMet('deliverables_accepted', (int) $p['id'])],
            [_t('إنجاز جميع المهام', 'All tasks done'), !DB::val("SELECT COUNT(*) FROM tasks WHERE project_id = ? AND status <> 'done'", [$p['id']])],
            [_t('إغلاق المخاطر والمشكلات المفتوحة', 'Risks & issues closed'), !DB::val("SELECT COUNT(*) FROM risks WHERE project_id = ? AND status IN ('open','mitigating')", [$p['id']]) && !DB::val("SELECT COUNT(*) FROM issues WHERE project_id = ? AND status <> 'resolved'", [$p['id']])],
            [_t('عدم وجود طلبات تغيير معلقة', 'No pending change requests'), !DB::val("SELECT COUNT(*) FROM change_requests WHERE project_id = ? AND status IN ('draft','submitted')", [$p['id']])],
            [_t('توثيق الدروس المستفادة', 'Lessons learned documented'), (bool) DB::val('SELECT COUNT(*) FROM lessons WHERE project_id = ?', [$p['id']])],
            [_t('تحديد المنافع ومؤشرات قياسها', 'Benefits defined'), (bool) DB::val('SELECT COUNT(*) FROM benefits WHERE project_id = ?', [$p['id']])],
            [_t('استكمال العقود المالية', 'Contracts completed'), !DB::val("SELECT COUNT(*) FROM contracts WHERE project_id = ? AND status IN ('draft','active')", [$p['id']])],
        ];
        $benefits = DB::all('SELECT * FROM benefits WHERE project_id = ?', [$p['id']]);
        $lessons = DB::all('SELECT * FROM lessons WHERE project_id = ? ORDER BY id DESC', [$p['id']]);
        $appr = Workflow::current('closure', (int) $p['id']);
        $this->render('projects/closure', compact('p', 'checks', 'benefits', 'lessons', 'appr') + ['tab' => 'closure', 'title' => _t('إغلاق المشروع', 'Project closure')]);
    }

    public function closureSubmit(): void
    {
        $p = $this->project(reqi('id'), 'projects.close');
        if (!Lifecycle::gateMet('deliverables_accepted', (int) $p['id'])) { flash('error', _t('لا يمكن طلب الإغلاق قبل قبول جميع المخرجات', 'All deliverables must be accepted first')); back(); }
        $r = Workflow::start('closure', (int) $p['id'], _t('إغلاق مشروع: ', 'Closure: ') . $p['name_ar'], ['project_id' => $p['id'], 'unit_id' => $p['owner_unit_id'], 'category_id' => $p['category_id'], 'amount' => $p['budget_approved']]);
        if ($r !== 'approved') DB::update('projects', ['status' => 'completed'], 'id = ?', [$p['id']]);
        flash('success', $r === 'approved' ? _t('تم إغلاق المشروع', 'Project closed') : _t('تم إرسال طلب الإغلاق للاعتماد', 'Closure submitted'));
        redirect('projects/closure', ['id' => $p['id']]);
    }

    /* ---------------- History ---------------- */
    public function history(): void
    {
        $p = $this->project(reqi('id'));
        $pid = (int) $p['id'];
        $logs = DB::all("SELECT * FROM audit_log WHERE (entity_type = 'project' AND entity_id = ?)
            OR (entity_type = 'task' AND entity_id IN (SELECT id FROM tasks WHERE project_id = ?))
            OR (entity_type = 'deliverable' AND entity_id IN (SELECT id FROM deliverables WHERE project_id = ?))
            OR (entity_type = 'milestone' AND entity_id IN (SELECT id FROM milestones WHERE project_id = ?))
            OR (entity_type IN ('risks','issues','changes','budget','contracts','costs','benefits','lessons') AND entity_id IN (SELECT id FROM risks WHERE project_id = ? UNION SELECT id FROM issues WHERE project_id = ? UNION SELECT id FROM change_requests WHERE project_id = ? UNION SELECT id FROM costs WHERE project_id = ?))
            OR (entity_type IN ('request','charter','plan','closure','report','change') AND entity_id IN (SELECT entity_id FROM approvals WHERE project_id = ?))
            ORDER BY id DESC LIMIT 300", [$pid, $pid, $pid, $pid, $pid, $pid, $pid, $pid, $pid]);
        $this->render('projects/history', ['p' => $p, 'logs' => $logs, 'tab' => 'history', 'title' => _t('سجل المشروع', 'Project history')]);
    }
}
