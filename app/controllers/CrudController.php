<?php
class CrudController extends Controller
{
    private function def(): array
    {
        $e = (string) req('e');
        $d = CrudDefs::get($e);
        if (!$d) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        $d['key'] = $e;
        return $d;
    }

    private function ctx(array $d, ?array $row = null): ?array
    {
        if (empty($d['project'])) {
            require_perm($d['perm_view'] ?? 'settings.manage');
            return null;
        }
        $pid = $row ? (int) $row['project_id'] : reqi('project_id');
        return $this->project($pid, $d['perm_view'] ?? 'projects.view');
    }

    private function canEdit(array $d, ?array $p): bool
    {
        return $p ? can($d['perm_edit'], (int) $p['id']) : can($d['perm_edit']);
    }

    public function index(): void
    {
        $d = $this->def();
        $p = $this->ctx($d);
        $where = '1=1'; $params = [];
        if ($p) { $where = 'project_id = ?'; $params[] = $p['id']; }
        if (!empty($d['filter']) && req('f') !== null && req('f') !== '') { $where .= ' AND ' . $d['filter'] . ' = ?'; $params[] = req('f'); }
        $rows = DB::all("SELECT * FROM {$d['table']} WHERE $where ORDER BY {$d['order']}", $params);
        $this->render('crud/index', ['d' => $d, 'p' => $p, 'rows' => $rows, 'canEdit' => $this->canEdit($d, $p), 'title' => _t($d['title'][0], $d['title'][1])]);
    }

    public function view(): void
    {
        $d = $this->def();
        $row = DB::row("SELECT * FROM {$d['table']} WHERE id = ?", [reqi('id')]);
        if (!$row) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); return; }
        $p = $this->ctx($d, $row);
        $appr = !empty($d['workflow']) ? Workflow::current($d['workflow'], (int) $row['id']) : null;
        $this->render('crud/view', ['d' => $d, 'p' => $p, 'row' => $row, 'appr' => $appr, 'canEdit' => $this->canEdit($d, $p), 'title' => _t($d['single'][0], $d['single'][1])]);
    }

    public function form(): void
    {
        $d = $this->def();
        $row = reqi('id') ? DB::row("SELECT * FROM {$d['table']} WHERE id = ?", [reqi('id')]) : null;
        $p = $this->ctx($d, $row);
        if (!$this->canEdit($d, $p)) require_perm('__none__');
        if ($row && !empty($d['editable_status']) && !in_array($row['status'], $d['editable_status'], true)) {
            flash('warning', _t('لا يمكن تعديل السجل في حالته الحالية', 'Record cannot be edited in its current status'));
            redirect('crud/view', ['e' => $d['key'], 'id' => $row['id']]);
        }
        if (!$row) {
            $row = [];
            foreach ($d['fields'] as $k => $f) $row[$k] = $d['defaults'][$k] ?? (req($k) ?? null);
        }
        $this->render('crud/form', ['d' => $d, 'p' => $p, 'row' => $row, 'title' => _t($d['single'][0], $d['single'][1])]);
    }

    public function save(): void
    {
        $d = $this->def();
        $id = reqi('id');
        $old = $id ? DB::row("SELECT * FROM {$d['table']} WHERE id = ?", [$id]) : null;
        $p = $this->ctx($d, $old);
        if (!$this->canEdit($d, $p)) require_perm('__none__');
        if ($old && !empty($d['editable_status']) && !in_array($old['status'], $d['editable_status'], true)) back();

        $row = []; $errors = [];
        foreach ($d['fields'] as $k => $f) {
            if (!empty($f['readonly'])) continue;
            $v = $_POST[$k] ?? null;
            if ($f[0] === 'check') $v = !empty($v) ? 1 : 0;
            elseif (is_string($v)) { $v = trim($v); if ($v === '') $v = null; }
            if (in_array($f[0], ['money', 'number'], true) && $v !== null) $v = is_numeric(str_replace(',', '', (string) $v)) ? (float) str_replace(',', '', (string) $v) : null;
            if ($f[0] === 'scale' && $v !== null) $v = max(1, min(5, (int) $v));
            if ($f[0] === 'date' && $v !== null && !preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) $v)) $v = null;
            if ($v !== null && (str_starts_with($f[0], 'select:') || in_array($f[0], ['users', 'units'], true) || str_starts_with($f[0], 'lookup:') || in_array($f[0], ['contracts', 'milestones', 'objectives', 'portfolios', 'programs'], true))) {
                $opts = CrudDefs::options($f[0], $p['id'] ?? null);
                if (!isset($opts[$v])) $v = null;
            }
            if (!empty($f['req']) && ($v === null || $v === '')) $errors[] = _t($f[1], $f[2]);
            $row[$k] = $v;
        }
        if ($errors) {
            flash('error', _t('حقول مطلوبة: ', 'Required: ') . implode('، ', $errors));
            back();
        }
        if ($p) $row['project_id'] = $p['id'];
        if (!$old) {
            foreach ($d['defaults'] ?? [] as $k => $v) {
                if (array_key_exists($k, $row) && $row[$k] !== null) continue;
                $row[$k] = $v === 'uid' ? uid() : ($v === 'now' ? DB::now() : $v);
            }
        }
        if (isset($d['before'])) $d['before']($row, $old);
        if ($old) {
            DB::update($d['table'], $row, 'id = ?', [$id]);
            Audit::log('update', $d['key'], $id, $row);
        } else {
            $id = DB::insert($d['table'], $row);
            Audit::log('create', $d['key'], $id, $row);
        }
        if (isset($d['after'])) $d['after']($row, $id, $old);
        if ($p) Progress::touch((int) $p['id']);
        flash('success', _t('تم الحفظ', 'Saved'));
        if (!empty($d['workflow'])) redirect('crud/view', ['e' => $d['key'], 'id' => $id]);
        if ($p) redirect('crud/index', ['e' => $d['key'], 'project_id' => $p['id']]);
        redirect('crud/index', ['e' => $d['key']]);
    }

    public function delete(): void
    {
        $d = $this->def();
        $row = DB::row("SELECT * FROM {$d['table']} WHERE id = ?", [reqi('id')]);
        if (!$row) back();
        $p = $this->ctx($d, $row);
        if (!$this->canEdit($d, $p)) require_perm('__none__');
        if (!empty($d['editable_status']) && !in_array($row['status'], $d['editable_status'], true)) { flash('error', _t('لا يمكن حذف سجل قيد الاعتماد أو معتمد', 'Cannot delete a submitted/approved record')); back(); }
        try {
            DB::delete($d['table'], 'id = ?', [$row['id']]);
            Audit::log('delete', $d['key'], $row['id'], $row);
            flash('success', _t('تم الحذف', 'Deleted'));
        } catch (PDOException $e) { flash('error', _t('تعذر الحذف لارتباط السجل ببيانات أخرى', 'Cannot delete: record in use')); }
        if ($p) { Progress::touch((int) $p['id']); redirect('crud/index', ['e' => $d['key'], 'project_id' => $p['id']]); }
        redirect('crud/index', ['e' => $d['key']]);
    }

    /** Submit a workflow-enabled record (change requests) */
    public function submit(): void
    {
        $d = $this->def();
        $row = DB::row("SELECT * FROM {$d['table']} WHERE id = ?", [reqi('id')]);
        if (!$row || empty($d['workflow'])) back();
        $p = $this->ctx($d, $row);
        if (!$this->canEdit($d, $p) || !in_array($row['status'], $d['editable_status'], true)) require_perm('__none__');
        DB::update($d['table'], ['status' => 'submitted'], 'id = ?', [$row['id']]);
        $res = Workflow::start($d['workflow'], (int) $row['id'], _t($d['single'][0], $d['single'][1]) . ' ' . ($row['ref_no'] ?? '') . ': ' . ($row['title'] ?? '') . ' – ' . $p['name_ar'], ['project_id' => $p['id'], 'unit_id' => $p['owner_unit_id'], 'category_id' => $p['category_id'], 'amount' => abs((float) ($row['impact_cost'] ?? 0))]);
        flash('success', $res === 'approved' ? _t('تم الاعتماد تلقائيًا', 'Auto-approved') : _t('تم الإرسال للاعتماد', 'Submitted for approval'));
        redirect('crud/view', ['e' => $d['key'], 'id' => $row['id']]);
    }
}
