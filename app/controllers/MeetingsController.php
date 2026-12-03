<?php
class MeetingsController extends Controller
{
    private function load(): array
    {
        $m = DB::row('SELECT * FROM meetings WHERE id = ?', [reqi('id')]);
        if (!$m) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        if ($m['project_id']) $this->project((int) $m['project_id']);
        elseif (!can('meetings.manage') && !DB::val('SELECT COUNT(*) FROM meeting_attendees WHERE meeting_id = ? AND user_id = ?', [$m['id'], uid()]) && !DB::val('SELECT COUNT(*) FROM meeting_actions WHERE meeting_id = ? AND owner_id = ?', [$m['id'], uid()])) require_perm('meetings.manage');
        return $m;
    }

    private function canManage(?int $pid): bool { return $pid ? can('meetings.manage', $pid) : can('meetings.manage'); }

    public function index(): void
    {
        $p = reqi('project_id') ? $this->project(reqi('project_id')) : null;
        if ($p) $rows = DB::all('SELECT * FROM meetings WHERE project_id = ? ORDER BY meeting_date DESC', [$p['id']]);
        else {
            $flt = Perm::projectFilter('p');
            $rows = DB::all("SELECT m.* FROM meetings m LEFT JOIN projects p ON p.id = m.project_id WHERE (m.project_id IS NULL AND (? = 1 OR m.id IN (SELECT meeting_id FROM meeting_attendees WHERE user_id = ?))) OR (m.project_id IS NOT NULL AND $flt) ORDER BY m.meeting_date DESC LIMIT 200", [can('meetings.manage') ? 1 : 0, uid()]);
        }
        $actions = DB::all("SELECT a.*, m.title mtitle, m.project_id FROM meeting_actions a JOIN meetings m ON m.id = a.meeting_id WHERE a.status = 'open'" . ($p ? ' AND m.project_id = ' . (int) $p['id'] : '') . ' ORDER BY a.due_date LIMIT 50');
        $this->render('meetings/index', ['p' => $p, 'rows' => $rows, 'actions' => $actions, 'tab' => 'meetings', 'title' => _t('الاجتماعات والقرارات', 'Meetings & decisions')]);
    }

    public function form(): void
    {
        $m = reqi('id') ? $this->load() : ['id' => 0, 'project_id' => reqi('project_id') ?: null, 'meeting_type' => reqi('project_id') ? 'project' : 'pmo', 'status' => 'scheduled', 'meeting_date' => date('Y-m-d 10:00')];
        if (!$this->canManage($m['project_id'] ? (int) $m['project_id'] : null)) require_perm('__none__');
        $att = $m['id'] ? DB::col('SELECT user_id FROM meeting_attendees WHERE meeting_id = ?', [$m['id']]) : [];
        $p = $m['project_id'] ? DB::row('SELECT * FROM projects WHERE id = ?', [$m['project_id']]) : null;
        $this->render('meetings/form', ['m' => $m, 'att' => $att, 'p' => $p, 'tab' => 'meetings', 'title' => _t('اجتماع', 'Meeting')]);
    }

    public function save(): void
    {
        $id = reqi('id'); $old = $id ? $this->load() : null;
        $d = $this->fields(['project_id', 'title', 'meeting_type', 'meeting_date', 'location', 'agenda', 'minutes', 'status']);
        $d['project_id'] = $old ? $old['project_id'] : ((int) $d['project_id'] ?: null);
        if (!$this->canManage($d['project_id'] ? (int) $d['project_id'] : null)) require_perm('__none__');
        if (!$d['title'] || !$d['meeting_date']) { flash('error', _t('العنوان والموعد مطلوبان', 'Title and date required')); back(); }
        $d['meeting_date'] = str_replace('T', ' ', $d['meeting_date']);
        if (!in_array($d['meeting_type'], Lang::enumKeys('meeting_type'), true)) $d['meeting_type'] = 'project';
        if (!in_array($d['status'], Lang::enumKeys('meeting_status'), true)) $d['status'] = 'scheduled';
        if ($old) { DB::update('meetings', $d, 'id = ?', [$id]); Audit::log('update', 'meeting', $id); }
        else { $id = DB::insert('meetings', $d + ['created_by' => uid(), 'created_at' => DB::now()]); Audit::log('create', 'meeting', $id); }
        $present = array_map('intval', (array) ($_POST['attended'] ?? []));
        $oldAtt = DB::col('SELECT user_id FROM meeting_attendees WHERE meeting_id = ?', [$id]);
        DB::delete('meeting_attendees', 'meeting_id = ?', [$id]);
        foreach ((array) ($_POST['attendees'] ?? []) as $u) {
            DB::insert('meeting_attendees', ['meeting_id' => $id, 'user_id' => (int) $u, 'attended' => in_array((int) $u, $present, true) ? 1 : 0]);
            if (!in_array((string) $u, array_map('strval', $oldAtt), true)) Notifier::send((int) $u, 'meeting', _t('دعوة اجتماع: ', 'Meeting invitation: ') . $d['title'], $d['meeting_date'] . ' – ' . ($d['location'] ?? ''), url('meetings/view', ['id' => $id]));
        }
        flash('success', _t('تم حفظ الاجتماع', 'Meeting saved'));
        redirect('meetings/view', ['id' => $id]);
    }

    public function view(): void
    {
        $m = $this->load();
        $att = DB::all('SELECT * FROM meeting_attendees WHERE meeting_id = ?', [$m['id']]);
        $actions = DB::all('SELECT * FROM meeting_actions WHERE meeting_id = ? ORDER BY id', [$m['id']]);
        $p = $m['project_id'] ? DB::row('SELECT * FROM projects WHERE id = ?', [$m['project_id']]) : null;
        $this->render('meetings/view', ['m' => $m, 'att' => $att, 'actions' => $actions, 'p' => $p, 'canM' => $this->canManage($m['project_id'] ? (int) $m['project_id'] : null), 'tab' => 'meetings', 'title' => $m['title']]);
    }

    public function action(): void
    {
        $m = $this->load();
        if (!$this->canManage($m['project_id'] ? (int) $m['project_id'] : null)) require_perm('__none__');
        if (post('status_id')) {
            $a = DB::row('SELECT * FROM meeting_actions WHERE id = ? AND meeting_id = ?', [(int) post('status_id'), $m['id']]);
            if ($a && in_array(post('status'), ['open', 'done', 'cancelled'], true)) DB::update('meeting_actions', ['status' => post('status')], 'id = ?', [$a['id']]);
        } else {
            $d = $this->fields(['action_type', 'description', 'owner_id', 'due_date']);
            if (!$d['description']) back();
            if (!in_array($d['action_type'], ['decision', 'recommendation', 'action'], true)) $d['action_type'] = 'action';
            $aid = DB::insert('meeting_actions', $d + ['meeting_id' => $m['id'], 'status' => 'open']);
            if ($d['owner_id']) Notifier::send((int) $d['owner_id'], 'meeting_action', _t('تكليف من اجتماع: ', 'Meeting action: ') . excerpt($d['description'], 80), $m['title'], url('meetings/view', ['id' => $m['id']]));
            Audit::log('create', 'meeting_action', $aid);
        }
        redirect('meetings/view', ['id' => $m['id']]);
    }

    /** Convert a meeting recommendation/action into a real project task */
    public function toTask(): void
    {
        $m = $this->load();
        $a = DB::row('SELECT * FROM meeting_actions WHERE id = ? AND meeting_id = ?', [reqi('action_id'), $m['id']]);
        $pid = (int) ($m['project_id'] ?: post('project_id'));
        if (!$a || !$pid || $a['task_id']) back();
        $this->project($pid, 'plan.edit');
        $tid = DB::insert('tasks', ['project_id' => $pid, 'name' => mb_substr($a['description'], 0, 250), 'description' => _t('من اجتماع: ', 'From meeting: ') . $m['title'], 'assignee_id' => $a['owner_id'], 'status' => 'todo', 'priority' => 'high', 'start_date' => DB::today(), 'end_date' => $a['due_date'], 'weight' => 1, 'progress' => 0, 'source' => 'meeting', 'created_by' => uid(), 'created_at' => DB::now()]);
        DB::update('meeting_actions', ['task_id' => $tid], 'id = ?', [$a['id']]);
        Audit::log('meeting.to_task', 'task', $tid, ['meeting' => $m['id']]);
        if ($a['owner_id']) Notifier::send((int) $a['owner_id'], 'task', _t('مهمة جديدة من اجتماع: ', 'New task from meeting: ') . excerpt($a['description'], 80), '', url('tasks/view', ['id' => $tid]));
        Progress::touch($pid);
        flash('success', _t('تم تحويل التكليف إلى مهمة في المشروع', 'Converted to a project task'));
        redirect('meetings/view', ['id' => $m['id']]);
    }
}
