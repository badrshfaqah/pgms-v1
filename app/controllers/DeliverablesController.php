<?php
class DeliverablesController extends Controller
{
    private function load(): array
    {
        $d = DB::row('SELECT * FROM deliverables WHERE id = ?', [reqi('id')]);
        if (!$d) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        return $d;
    }

    public function form(): void
    {
        $d = reqi('id') ? $this->load() : null;
        $p = $this->project($d ? (int) $d['project_id'] : reqi('project_id'), 'plan.edit');
        $d = $d ?: ['id' => 0, 'weight' => 50, 'milestone_id' => reqi('milestone_id') ?: null, 'owner_id' => $p['manager_id'], 'beneficiary_unit_id' => $p['owner_unit_id'], 'sort' => 0];
        $this->render('projects/deliverable_form', ['p' => $p, 'd' => $d, 'tab' => 'milestones', 'title' => _t('مخرج', 'Deliverable')]);
    }

    public function save(): void
    {
        $id = reqi('id');
        $old = $id ? $this->load() : null;
        $p = $this->project($old ? (int) $old['project_id'] : reqi('project_id'), 'plan.edit');
        $d = $this->fields(['name', 'description', 'milestone_id', 'weight', 'owner_id', 'beneficiary_unit_id', 'acceptance_criteria', 'start_date', 'due_date', 'progress_manual', 'sort']);
        if (!$d['name'] || !$d['due_date']) { flash('error', _t('الاسم وتاريخ الاستحقاق مطلوبان', 'Name and due date required')); back(); }
        if ($d['milestone_id'] && !DB::val('SELECT COUNT(*) FROM milestones WHERE id = ? AND project_id = ?', [$d['milestone_id'], $p['id']])) $d['milestone_id'] = null;
        $d['weight'] = max(0, (float) $d['weight']); $d['progress_manual'] = max(0, min(100, (float) $d['progress_manual'])); $d['sort'] = (int) $d['sort'];
        if ($old && in_array($old['status'], ['accepted'], true)) unset($d['progress_manual']);
        if ($old) { DB::update('deliverables', $d, 'id = ?', [$id]); Audit::log('update', 'deliverable', $id, $d); }
        else { $d['project_id'] = $p['id']; $d['status'] = 'not_started'; $id = DB::insert('deliverables', $d); Audit::log('create', 'deliverable', $id, $d); }
        Progress::touch((int) $p['id']);
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('deliverables/view', ['id' => $id]);
    }

    public function view(): void
    {
        $d = $this->load();
        $p = $this->project((int) $d['project_id']);
        $ms = $d['milestone_id'] ? DB::row('SELECT * FROM milestones WHERE id = ?', [$d['milestone_id']]) : null;
        $tasks = DB::all('SELECT * FROM tasks WHERE deliverable_id = ? ORDER BY sort, id', [$d['id']]);
        $docs = DB::all("SELECT * FROM documents WHERE entity_type = 'deliverable' AND entity_id = ? ORDER BY id DESC", [$d['id']]);
        $appr = Workflow::current('deliverable', (int) $d['id']);
        $history = DB::all("SELECT * FROM approvals WHERE entity_type = 'deliverable' AND entity_id = ? ORDER BY id DESC", [$d['id']]);
        $this->render('projects/deliverable', compact('p', 'd', 'ms', 'tasks', 'docs', 'appr', 'history') + ['tab' => 'milestones', 'title' => $d['name']]);
    }

    public function progress(): void
    {
        $d = $this->load();
        $this->project((int) $d['project_id'], 'deliverables.submit');
        if ($d['status'] === 'accepted') back();
        DB::update('deliverables', ['progress_manual' => max(0, min(100, (float) post('progress_manual')))], 'id = ?', [$d['id']]);
        Audit::log('progress', 'deliverable', $d['id'], ['progress' => post('progress_manual')]);
        Progress::touch((int) $d['project_id']);
        redirect('deliverables/view', ['id' => $d['id']]);
    }

    /** Hand-over: submit deliverable for acceptance by the beneficiary */
    public function submit(): void
    {
        $d = $this->load();
        $p = $this->project((int) $d['project_id'], 'deliverables.submit');
        if (!in_array($d['status'], ['not_started', 'in_progress', 'returned', 'rejected'], true)) back();
        if (!DB::val("SELECT COUNT(*) FROM documents WHERE entity_type = 'deliverable' AND entity_id = ?", [$d['id']]) && !post('no_docs')) {
            flash('error', _t('يرجى إرفاق مستند التسليم/الإثبات قبل التسليم (أو التأكيد بعدم الحاجة).', 'Attach a handover document first (or confirm none needed).'));
            back();
        }
        DB::update('deliverables', ['status' => 'submitted', 'delivered_at' => DB::now(), 'progress_manual' => 100], 'id = ?', [$d['id']]);
        Audit::log('deliverable.submit', 'deliverable', $d['id'], ['note' => post('note')]);
        $r = Workflow::start('deliverable', (int) $d['id'], _t('قبول مخرج: ', 'Accept deliverable: ') . $d['name'] . ' – ' . $p['name_ar'], ['project_id' => $p['id'], 'unit_id' => $d['beneficiary_unit_id'] ?: $p['owner_unit_id'], 'category_id' => $p['category_id']]);
        Progress::touch((int) $p['id']);
        flash('success', $r === 'approved' ? _t('تم قبول المخرج', 'Deliverable accepted') : _t('تم تسليم المخرج وإرساله للقبول', 'Deliverable submitted for acceptance'));
        redirect('deliverables/view', ['id' => $d['id']]);
    }

    public function delete(): void
    {
        $d = $this->load();
        $p = $this->project((int) $d['project_id'], 'plan.edit');
        if ($d['status'] === 'accepted' || $d['status'] === 'submitted') { flash('error', _t('لا يمكن حذف مخرج مُسلَّم أو مقبول', 'Cannot delete a submitted/accepted deliverable')); back(); }
        DB::update('tasks', ['deliverable_id' => null], 'deliverable_id = ?', [$d['id']]);
        DB::delete('deliverables', 'id = ?', [$d['id']]);
        Audit::log('delete', 'deliverable', $d['id'], $d);
        Progress::touch((int) $p['id']);
        redirect('projects/milestones', ['id' => $p['id']]);
    }
}
