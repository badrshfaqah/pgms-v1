<?php
class OrgController extends Controller
{
    public function index(): void
    {
        require_perm('org.manage');
        $types = DB::map('SELECT * FROM org_unit_types');
        $counts = []; foreach (DB::all('SELECT unit_id, COUNT(*) n FROM users WHERE is_active = 1 GROUP BY unit_id') as $r) $counts[(int) $r['unit_id']] = (int) $r['n'];
        $pcounts = []; foreach (DB::all("SELECT owner_unit_id, COUNT(*) n FROM projects WHERE status NOT IN ('closed','cancelled') GROUP BY owner_unit_id") as $r) $pcounts[(int) $r['owner_unit_id']] = (int) $r['n'];
        $this->render('org/index', ['types' => $types, 'counts' => $counts, 'pcounts' => $pcounts, 'title' => _t('الهيكل التنظيمي', 'Organisation structure')]);
    }

    public function form(): void
    {
        require_perm('org.manage');
        $u = reqi('id') ? DB::row('SELECT * FROM org_units WHERE id = ?', [reqi('id')]) : ['id' => 0, 'parent_id' => reqi('parent_id') ?: null, 'is_active' => 1, 'sort' => 0];
        $this->render('org/form', ['u' => $u, 'title' => _t('وحدة تنظيمية', 'Org unit')]);
    }

    public function save(): void
    {
        require_perm('org.manage');
        $id = reqi('id');
        $d = $this->fields(['parent_id', 'type_id', 'code', 'name_ar', 'name_en', 'manager_id', 'sort']);
        if (!$d['name_ar']) { flash('error', _t('الاسم مطلوب', 'Name required')); back(); }
        $d['is_active'] = post('is_active') ? 1 : 0; $d['is_pmo'] = post('is_pmo') ? 1 : 0; $d['sort'] = (int) $d['sort'];
        if ($id && $d['parent_id'] && in_array((int) $d['parent_id'], Cache::unitSubtree($id), true)) { flash('error', _t('لا يمكن جعل الوحدة تابعة لإحدى وحداتها الفرعية', 'Cannot nest a unit under its own descendant')); back(); }
        if ($id) DB::update('org_units', $d, 'id = ?', [$id]); else $id = DB::insert('org_units', $d);
        Audit::log('org.save', 'org_unit', $id, $d);
        Cache::reset();
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('org/index');
    }

    public function delete(): void
    {
        require_perm('org.manage');
        $id = reqi('id');
        if (DB::val('SELECT COUNT(*) FROM org_units WHERE parent_id = ?', [$id]) || DB::val('SELECT COUNT(*) FROM users WHERE unit_id = ?', [$id]) || DB::val('SELECT COUNT(*) FROM projects WHERE owner_unit_id = ?', [$id])) {
            flash('error', _t('لا يمكن حذف وحدة لها وحدات فرعية أو موظفون أو مشاريع – يمكن تعطيلها بدلًا من ذلك', 'Unit in use – deactivate instead'));
            back();
        }
        DB::delete('org_units', 'id = ?', [$id]);
        Audit::log('org.delete', 'org_unit', $id);
        redirect('org/index');
    }
}
