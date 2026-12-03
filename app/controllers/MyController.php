<?php
class MyController extends Controller
{
    public function lang(): void
    {
        $l = req('l') === 'en' ? 'en' : 'ar';
        $_SESSION['lang'] = $l;
        if (Auth::user()) DB::update('users', ['lang' => $l], 'id = ?', [uid()]);
        back();
    }

    public function index(): void
    {
        $u = uid();
        $today = DB::today();
        $myProjects = DB::all("SELECT DISTINCT p.* FROM projects p LEFT JOIN project_members m ON m.project_id = p.id WHERE (m.user_id = ? OR p.manager_id = ? OR p.sponsor_id = ? OR p.owner_id = ?) AND p.status NOT IN ('closed','cancelled') ORDER BY p.end_date", [$u, $u, $u, $u]);
        $tasks = DB::all("SELECT t.*, p.name_ar pname, p.name_en pname_en FROM tasks t JOIN projects p ON p.id = t.project_id WHERE t.assignee_id = ? AND t.status <> 'done' AND p.status NOT IN ('closed','cancelled') ORDER BY CASE WHEN t.end_date IS NULL THEN 1 ELSE 0 END, t.end_date LIMIT 50", [$u]);
        $approvals = DB::all("SELECT x.*, a.title, a.entity_type, a.submitted_at, a.id aid FROM approval_actions x JOIN approvals a ON a.id = x.approval_id WHERE x.status = 'pending' AND (x.approver_id = ? OR x.approver_id IN (SELECT user_id FROM delegations WHERE delegate_id = ? AND is_active = 1 AND date_from <= ? AND date_to >= ?)) ORDER BY x.due_at", [$u, $u, $today, $today]);
        $notifs = DB::all('SELECT * FROM notifications WHERE user_id = ? ORDER BY id DESC LIMIT 8', [$u]);
        $actions = DB::all("SELECT a.*, m.title mtitle FROM meeting_actions a JOIN meetings m ON m.id = a.meeting_id WHERE a.owner_id = ? AND a.status = 'open' ORDER BY a.due_date", [$u]);
        $deliverables = DB::all("SELECT d.*, p.name_ar pname FROM deliverables d JOIN projects p ON p.id = d.project_id WHERE d.owner_id = ? AND d.status NOT IN ('accepted') ORDER BY d.due_date LIMIT 10", [$u]);
        $this->render('my/index', compact('myProjects', 'tasks', 'approvals', 'notifs', 'actions', 'deliverables') + ['title' => _t('صفحتي', 'My workspace')]);
    }

    public function tasks(): void
    {
        $_GET['mine'] = 1;
        (new TasksController())->board();
    }

    public function profile(): void
    {
        $u = Auth::user();
        if (is_post()) {
            $data = $this->fields(['full_name_ar', 'full_name_en', 'phone', 'email']);
            if (!$data['full_name_ar']) { flash('error', _t('الاسم مطلوب', 'Name is required')); back(); }
            $data['lang'] = post('lang') === 'en' ? 'en' : 'ar';
            DB::update('users', $data + ['updated_at' => DB::now()], 'id = ?', [$u['id']]);
            $_SESSION['lang'] = $data['lang'];
            Audit::log('profile.update', 'user', $u['id']);
            flash('success', _t('تم تحديث الملف الشخصي', 'Profile updated'));
            redirect('my/profile');
        }
        $roles = DB::all('SELECT ur.*, r.name_ar, r.name_en FROM user_roles ur JOIN roles r ON r.id = ur.role_id WHERE ur.user_id = ?', [$u['id']]);
        $members = DB::all('SELECT m.*, r.name_ar, r.name_en, p.name_ar pname, p.name_en pname_en, p.code FROM project_members m JOIN roles r ON r.id = m.role_id JOIN projects p ON p.id = m.project_id WHERE m.user_id = ? ORDER BY p.code', [$u['id']]);
        $this->render('my/profile', ['u' => $u, 'roles' => $roles, 'members' => $members, 'title' => _t('ملفي الشخصي', 'My profile')]);
    }

    public function password(): void
    {
        if (is_post()) {
            $u = DB::row('SELECT * FROM users WHERE id = ?', [uid()]);
            $new = (string) post('new');
            if (!password_verify((string) post('current'), $u['password_hash'])) { flash('error', _t('كلمة المرور الحالية غير صحيحة', 'Current password is wrong')); redirect('my/password'); }
            if ($new !== (string) post('confirm')) { flash('error', _t('كلمتا المرور غير متطابقتين', 'Passwords do not match')); redirect('my/password'); }
            if ($err = Auth::validatePassword($new)) { flash('error', $err); redirect('my/password'); }
            DB::update('users', ['password_hash' => password_hash($new, PASSWORD_DEFAULT), 'must_change_password' => 0, 'updated_at' => DB::now()], 'id = ?', [uid()]);
            Audit::log('password.change', 'user', uid());
            session_regenerate_id(true);
            flash('success', _t('تم تغيير كلمة المرور', 'Password changed'));
            redirect('my/index');
        }
        $this->render('my/password', ['title' => _t('تغيير كلمة المرور', 'Change password')]);
    }

    public function delegation(): void
    {
        if (is_post()) {
            if (post('end')) {
                DB::update('delegations', ['is_active' => 0], 'id = ? AND user_id = ?', [(int) post('end'), uid()]);
                Audit::log('delegation.end', 'delegation', (int) post('end'));
            } else {
                $d = $this->fields(['delegate_id', 'date_from', 'date_to', 'reason']);
                if (!$d['delegate_id'] || (int) $d['delegate_id'] === uid() || !$d['date_from'] || !$d['date_to'] || $d['date_to'] < $d['date_from']) { flash('error', _t('بيانات التفويض غير مكتملة', 'Invalid delegation')); back(); }
                $id = DB::insert('delegations', $d + ['user_id' => uid(), 'is_active' => 1]);
                Audit::log('delegation.create', 'delegation', $id, $d);
                Notifier::send((int) $d['delegate_id'], 'delegation', _t('تم تفويضك من ', 'You were delegated by ') . user_name(uid()), $d['date_from'] . ' → ' . $d['date_to'], url('approvals/index'));
            }
            flash('success', _t('تم الحفظ', 'Saved'));
            redirect('my/delegation');
        }
        $rows = DB::all('SELECT * FROM delegations WHERE user_id = ? OR delegate_id = ? ORDER BY id DESC', [uid(), uid()]);
        $this->render('my/delegation', ['rows' => $rows, 'title' => _t('التفويض', 'Delegation')]);
    }
}
