<?php
class TasksController extends Controller
{
    private function load(): array
    {
        $t = DB::row('SELECT * FROM tasks WHERE id = ?', [reqi('id')]);
        if (!$t) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        return $t;
    }

    public static function canUpdate(array $t): bool
    {
        $pid = (int) $t['project_id'];
        return can('plan.edit', $pid) || (can('tasks.update', $pid) && (int) $t['assignee_id'] === uid());
    }

    /** Project tasks (or my tasks) as list / kanban / calendar */
    public function board(): void
    {
        $mine = (bool) req('mine');
        $view = in_array(req('view'), ['list', 'kanban', 'calendar'], true) ? req('view') : 'list';
        $p = null; $w = ['1=1']; $a = [];
        if ($mine) {
            $w[] = 't.assignee_id = ?'; $a[] = uid();
            $w[] = "p.status NOT IN ('closed','cancelled')";
        } else {
            $p = $this->project(reqi('project_id'));
            $w[] = 't.project_id = ?'; $a[] = $p['id'];
            $w[] = 't.id NOT IN (SELECT parent_id FROM tasks WHERE parent_id IS NOT NULL AND project_id = ' . (int) $p['id'] . ')';
        }
        if ($s = req('status')) { $w[] = 't.status = ?'; $a[] = $s; }
        if ($as = reqi('assignee_id')) { $w[] = 't.assignee_id = ?'; $a[] = $as; }
        if ($tm = reqi('team_id')) { $w[] = 't.team_id = ?'; $a[] = $tm; }
        if (req('late')) { $w[] = "t.status <> 'done' AND t.end_date < ?"; $a[] = DB::today(); }
        $tasks = DB::all('SELECT t.*, p.name_ar pname, p.name_en pname_en, p.code pcode FROM tasks t JOIN projects p ON p.id = t.project_id WHERE ' . implode(' AND ', $w) . ' ORDER BY CASE WHEN t.end_date IS NULL THEN 1 ELSE 0 END, t.end_date, t.sort', $a);
        $month = preg_match('/^\d{4}-\d{2}$/', (string) req('month')) ? req('month') : date('Y-m');
        $this->render('tasks/board', ['p' => $p, 'tasks' => $tasks, 'view' => $view, 'mine' => $mine, 'month' => $month, 'tab' => 'tasks', 'title' => $mine ? _t('مهامي', 'My tasks') : _t('مهام المشروع', 'Project tasks')]);
    }

    public function form(): void
    {
        $t = reqi('id') ? $this->load() : null;
        $p = $this->project($t ? (int) $t['project_id'] : reqi('project_id'), 'plan.edit');
        if (!$t) $t = ['id' => 0, 'status' => 'todo', 'priority' => 'medium', 'weight' => 1, 'progress' => 0, 'parent_id' => reqi('parent_id') ?: null, 'deliverable_id' => reqi('deliverable_id') ?: null, 'start_date' => DB::today()];
        $parents = DB::all('SELECT id, wbs_code, name FROM tasks WHERE project_id = ? AND id <> ? ORDER BY sort, id', [$p['id'], (int) $t['id']]);
        $deps = $t['id'] ? DB::col('SELECT depends_on_id FROM task_dependencies WHERE task_id = ?', [$t['id']]) : [];
        $this->render('tasks/form', ['p' => $p, 't' => $t, 'parents' => $parents, 'deps' => $deps, 'tab' => 'tasks', 'title' => _t('مهمة', 'Task')]);
    }

    public function save(): void
    {
        $id = reqi('id');
        $old = $id ? $this->load() : null;
        $p = $this->project($old ? (int) $old['project_id'] : reqi('project_id'), 'plan.edit');
        $d = $this->fields(['name', 'description', 'parent_id', 'deliverable_id', 'wbs_code', 'assignee_id', 'team_id', 'priority', 'status', 'start_date', 'end_date', 'weight', 'progress', 'est_hours', 'sort']);
        if (!$d['name']) { flash('error', _t('اسم المهمة مطلوب', 'Task name required')); back(); }
        if ($d['start_date'] && $d['end_date'] && $d['end_date'] < $d['start_date']) { flash('error', _t('تاريخ النهاية قبل البداية', 'End before start')); back(); }
        if ($d['parent_id'] && !DB::val('SELECT COUNT(*) FROM tasks WHERE id = ? AND project_id = ?', [$d['parent_id'], $p['id']])) $d['parent_id'] = null;
        if ($id && $d['parent_id']) { // prevent cycles
            $x = (int) $d['parent_id']; $guard = 0;
            while ($x && $guard++ < 100) { if ($x === $id) { $d['parent_id'] = $old['parent_id']; break; } $x = (int) DB::val('SELECT parent_id FROM tasks WHERE id = ?', [$x]); }
        }
        if ($d['deliverable_id'] && !DB::val('SELECT COUNT(*) FROM deliverables WHERE id = ? AND project_id = ?', [$d['deliverable_id'], $p['id']])) $d['deliverable_id'] = null;
        if (!in_array($d['status'], Lang::enumKeys('task_status'), true)) $d['status'] = 'todo';
        if (!in_array($d['priority'], Lang::enumKeys('priority'), true)) $d['priority'] = 'medium';
        $d['weight'] = max(0, (float) $d['weight']); $d['progress'] = max(0, min(100, (float) $d['progress'])); $d['est_hours'] = (float) $d['est_hours']; $d['sort'] = (int) $d['sort'];
        $this->statusRules($d, $old);
        if ($old) {
            DB::update('tasks', $d + ['updated_at' => DB::now()], 'id = ?', [$id]);
            Audit::log('update', 'task', $id, $d);
        } else {
            $id = DB::insert('tasks', $d + ['project_id' => $p['id'], 'created_by' => uid(), 'created_at' => DB::now(), 'updated_at' => DB::now()]);
            Audit::log('create', 'task', $id, $d);
        }
        DB::delete('task_dependencies', 'task_id = ?', [$id]);
        foreach ((array) ($_POST['deps'] ?? []) as $dep) if ((int) $dep && (int) $dep !== $id) DB::insert('task_dependencies', ['task_id' => $id, 'depends_on_id' => (int) $dep, 'dep_type' => 'FS']);
        if ($d['assignee_id'] && (!$old || (int) $old['assignee_id'] !== (int) $d['assignee_id'])) Notifier::send((int) $d['assignee_id'], 'task', _t('مهمة جديدة مسندة إليك: ', 'New task assigned: ') . $d['name'], $p['name_ar'], url('tasks/view', ['id' => $id]));
        Progress::touch((int) $p['id']);
        flash('success', _t('تم حفظ المهمة', 'Task saved'));
        redirect(post('back') === 'plan' ? 'projects/plan' : 'tasks/view', post('back') === 'plan' ? ['id' => $p['id']] : ['id' => $id]);
    }

    private function statusRules(array &$d, ?array $old): void
    {
        if ($d['status'] === 'done') { $d['progress'] = 100; $d['actual_end'] = $old['actual_end'] ?? DB::today(); }
        elseif ($d['progress'] >= 100 && $d['status'] !== 'review') { $d['status'] = 'done'; $d['actual_end'] = DB::today(); }
        else $d['actual_end'] = null;
        if (($d['progress'] > 0 || in_array($d['status'], ['in_progress', 'review', 'done'], true)) && empty($old['actual_start'])) $d['actual_start'] = DB::today();
        if ($d['status'] === 'todo' && $d['progress'] > 0) $d['status'] = 'in_progress';
    }

    public function view(): void
    {
        $t = $this->load();
        $p = $this->project((int) $t['project_id']);
        $comments = DB::all('SELECT * FROM task_comments WHERE task_id = ? ORDER BY id', [$t['id']]);
        $subs = DB::all('SELECT * FROM tasks WHERE parent_id = ? ORDER BY sort, id', [$t['id']]);
        $deps = DB::all('SELECT t.* FROM task_dependencies d JOIN tasks t ON t.id = d.depends_on_id WHERE d.task_id = ?', [$t['id']]);
        $docs = DB::all("SELECT * FROM documents WHERE entity_type = 'task' AND entity_id = ?", [$t['id']]);
        $dl = $t['deliverable_id'] ? DB::row('SELECT * FROM deliverables WHERE id = ?', [$t['deliverable_id']]) : null;
        $parent = $t['parent_id'] ? DB::row('SELECT * FROM tasks WHERE id = ?', [$t['parent_id']]) : null;
        $this->render('tasks/view', compact('t', 'p', 'comments', 'subs', 'deps', 'docs', 'dl', 'parent') + ['canUpd' => self::canUpdate($t), 'tab' => 'tasks', 'title' => $t['name']]);
    }

    /** Assignee update: progress, status, comment / blocker */
    public function progress(): void
    {
        $t = $this->load();
        $this->project((int) $t['project_id']);
        if (!self::canUpdate($t)) require_perm('__none__');
        if (DB::val('SELECT COUNT(*) FROM tasks WHERE parent_id = ?', [$t['id']])) { flash('warning', _t('نسبة المهمة الرئيسية تُحتسب من المهام الفرعية', 'Summary task progress is computed from sub-tasks')); back(); }
        $d = ['progress' => max(0, min(100, (float) post('progress'))), 'status' => in_array(post('status'), Lang::enumKeys('task_status'), true) ? post('status') : $t['status']];
        $this->statusRules($d, $t);
        DB::update('tasks', $d + ['updated_at' => DB::now()], 'id = ?', [$t['id']]);
        Audit::log('progress', 'task', $t['id'], $d);
        $note = trim((string) post('comment'));
        if ($note !== '') {
            $kind = post('kind') === 'blocker' ? 'blocker' : 'comment';
            DB::insert('task_comments', ['task_id' => $t['id'], 'user_id' => uid(), 'kind' => $kind, 'body' => $note, 'created_at' => DB::now()]);
            if ($kind === 'blocker') {
                DB::update('tasks', ['status' => 'blocked'], 'id = ?', [$t['id']]);
                $pm = (int) DB::val('SELECT manager_id FROM projects WHERE id = ?', [$t['project_id']]);
                Notifier::send($pm, 'blocker', _t('عائق مُبلّغ عنه: ', 'Blocker reported: ') . $t['name'], $note, url('tasks/view', ['id' => $t['id']]));
            }
        }
        Progress::touch((int) $t['project_id']);
        flash('success', _t('تم التحديث', 'Updated'));
        redirect('tasks/view', ['id' => $t['id']]);
    }

    /** Kanban drag & drop (AJAX) */
    public function move(): void
    {
        $t = DB::row('SELECT * FROM tasks WHERE id = ?', [reqi('id')]);
        if (!$t || !Perm::can('projects.view', (int) $t['project_id']) || !self::canUpdate($t)) json_out(['ok' => false, 'error' => _t('غير مصرح', 'Forbidden')], 403);
        $s = (string) post('status');
        if (!in_array($s, Lang::enumKeys('task_status'), true)) json_out(['ok' => false], 400);
        if (DB::val('SELECT COUNT(*) FROM tasks WHERE parent_id = ?', [$t['id']])) json_out(['ok' => false, 'error' => _t('مهمة رئيسية', 'Summary task')]);
        $d = ['status' => $s, 'progress' => $s === 'done' ? 100 : ($s === 'todo' ? 0 : (float) $t['progress'])];
        $this->statusRules($d, $t);
        DB::update('tasks', $d + ['updated_at' => DB::now()], 'id = ?', [$t['id']]);
        Audit::log('kanban.move', 'task', $t['id'], $d);
        Progress::touch((int) $t['project_id']);
        json_out(['ok' => true]);
    }

    public function delete(): void
    {
        $t = $this->load();
        $p = $this->project((int) $t['project_id'], 'plan.edit');
        DB::update('tasks', ['parent_id' => $t['parent_id']], 'parent_id = ?', [$t['id']]);
        DB::q('DELETE FROM task_dependencies WHERE task_id = ? OR depends_on_id = ?', [$t['id'], $t['id']]);
        DB::delete('task_comments', 'task_id = ?', [$t['id']]);
        DB::delete('tasks', 'id = ?', [$t['id']]);
        Audit::log('delete', 'task', $t['id'], $t);
        Progress::touch((int) $p['id']);
        flash('success', _t('تم حذف المهمة', 'Task deleted'));
        redirect('projects/plan', ['id' => $p['id']]);
    }

    public function export(): void
    {
        $p = $this->project(reqi('project_id'));
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="tasks-' . preg_replace('/[^A-Za-z0-9_-]/', '', (string) $p['code']) . '.csv"');
        $f = fopen('php://output', 'w');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, ['id', 'wbs_code', 'name', 'parent_wbs', 'assignee_username', 'start_date', 'end_date', 'weight', 'progress', 'status', 'priority', 'est_hours']);
        $wbs = DB::map('SELECT id, wbs_code FROM tasks WHERE project_id = ?', [$p['id']]);
        foreach (DB::all('SELECT t.*, u.username FROM tasks t LEFT JOIN users u ON u.id = t.assignee_id WHERE t.project_id = ? ORDER BY t.sort, t.id', [$p['id']]) as $t) {
            fputcsv($f, [$t['id'], $t['wbs_code'], $t['name'], $t['parent_id'] ? ($wbs[$t['parent_id']]['wbs_code'] ?? '') : '', $t['username'], $t['start_date'], $t['end_date'], $t['weight'], $t['progress'], $t['status'], $t['priority'], $t['est_hours']]);
        }
        exit;
    }

    /** CSV import: wbs_code,name,parent_wbs,assignee_username,start_date,end_date,weight,progress,status */
    public function import(): void
    {
        $p = $this->project(reqi('project_id'), 'plan.edit');
        if (is_post() && !empty($_FILES['file']['tmp_name'])) {
            $fh = fopen($_FILES['file']['tmp_name'], 'r');
            $head = fgetcsv($fh);
            if ($head) $head[0] = preg_replace('/^\xEF\xBB\xBF/', '', (string) $head[0]);
            $idx = array_flip(array_map('trim', (array) $head));
            if (!isset($idx['name'])) { flash('error', _t('الملف يجب أن يحتوي عمود name', 'CSV must contain a "name" column')); back(); }
            $byWbs = DB::map('SELECT id, wbs_code FROM tasks WHERE project_id = ? AND wbs_code IS NOT NULL', [$p['id']], 'wbs_code');
            $users = DB::map('SELECT id, username FROM users', [], 'username');
            $n = 0; $sort = (int) DB::val('SELECT COUNT(*) FROM tasks WHERE project_id = ?', [$p['id']]);
            $g = fn($row, $k) => isset($idx[$k]) ? trim((string) ($row[$idx[$k]] ?? '')) : '';
            while (($row = fgetcsv($fh)) !== false) {
                $name = $g($row, 'name'); if ($name === '') continue;
                $wbs = $g($row, 'wbs_code'); $pw = $g($row, 'parent_wbs');
                $d = ['project_id' => $p['id'], 'wbs_code' => $wbs ?: null, 'name' => mb_substr($name, 0, 250), 'parent_id' => $pw && isset($byWbs[$pw]) ? $byWbs[$pw]['id'] : null,
                    'assignee_id' => $users[$g($row, 'assignee_username')]['id'] ?? null, 'start_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $g($row, 'start_date')) ? $g($row, 'start_date') : null,
                    'end_date' => preg_match('/^\d{4}-\d{2}-\d{2}$/', $g($row, 'end_date')) ? $g($row, 'end_date') : null, 'weight' => (float) ($g($row, 'weight') ?: 1),
                    'progress' => max(0, min(100, (float) $g($row, 'progress'))), 'status' => in_array($g($row, 'status'), Lang::enumKeys('task_status'), true) ? $g($row, 'status') : 'todo',
                    'priority' => 'medium', 'sort' => $sort++, 'source' => 'import', 'created_by' => uid(), 'created_at' => DB::now()];
                $tid = DB::insert('tasks', $d);
                if ($wbs) $byWbs[$wbs] = ['id' => $tid, 'wbs_code' => $wbs];
                $n++;
            }
            Audit::log('tasks.import', 'project', $p['id'], ['count' => $n]);
            Progress::touch((int) $p['id']);
            flash('success', _t("تم استيراد $n مهمة", "$n tasks imported"));
            redirect('projects/plan', ['id' => $p['id']]);
        }
        $this->render('tasks/import', ['p' => $p, 'tab' => 'plan', 'title' => _t('استيراد المهام', 'Import tasks')]);
    }
}
