<?php
class MilestonesController extends Controller
{
    public function form(): void
    {
        $m = reqi('id') ? DB::row('SELECT * FROM milestones WHERE id = ?', [reqi('id')]) : null;
        $p = $this->project($m ? (int) $m['project_id'] : reqi('project_id'), 'plan.edit');
        $m = $m ?: ['id' => 0, 'weight' => 25, 'owner_id' => $p['manager_id'], 'sort' => (int) DB::val('SELECT COUNT(*) FROM milestones WHERE project_id = ?', [$p['id']])];
        $this->render('projects/milestone_form', ['p' => $p, 'm' => $m, 'tab' => 'milestones', 'title' => _t('معلم رئيسي', 'Milestone')]);
    }

    public function save(): void
    {
        $id = reqi('id');
        $old = $id ? DB::row('SELECT * FROM milestones WHERE id = ?', [$id]) : null;
        $p = $this->project($old ? (int) $old['project_id'] : reqi('project_id'), 'plan.edit');
        $d = $this->fields(['name', 'description', 'weight', 'owner_id', 'start_date', 'planned_date', 'sort']);
        if (!$d['name'] || !$d['planned_date']) { flash('error', _t('الاسم والتاريخ المخطط مطلوبان', 'Name and planned date required')); back(); }
        $d['weight'] = max(0, (float) $d['weight']); $d['sort'] = (int) $d['sort'];
        if (!(DB::val('SELECT COUNT(*) FROM deliverables WHERE milestone_id = ?', [$id]))) {
            if (post('achieved')) { $d['status'] = 'achieved'; $d['actual_date'] = $old['actual_date'] ?? DB::today(); } elseif ($old && $old['status'] === 'achieved') { $d['status'] = 'pending'; $d['actual_date'] = null; }
        }
        if ($old) { DB::update('milestones', $d, 'id = ?', [$id]); Audit::log('update', 'milestone', $id, $d); }
        else { $d['project_id'] = $p['id']; $id = DB::insert('milestones', $d); Audit::log('create', 'milestone', $id, $d); }
        Progress::touch((int) $p['id']);
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('projects/milestones', ['id' => $p['id']]);
    }

    public function delete(): void
    {
        $m = DB::row('SELECT * FROM milestones WHERE id = ?', [reqi('id')]);
        if (!$m) back();
        $p = $this->project((int) $m['project_id'], 'plan.edit');
        DB::update('deliverables', ['milestone_id' => null], 'milestone_id = ?', [$m['id']]);
        DB::delete('milestones', 'id = ?', [$m['id']]);
        Audit::log('delete', 'milestone', $m['id'], $m);
        Progress::touch((int) $p['id']);
        redirect('projects/milestones', ['id' => $p['id']]);
    }
}
