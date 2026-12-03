<?php
class ReportsController extends Controller
{
    private function load(): array
    {
        $r = DB::row('SELECT * FROM reports WHERE id = ?', [reqi('id')]);
        if (!$r) { http_response_code(404); View::render('partials/notfound', ['title' => '404']); exit; }
        if ($r['project_id']) require_perm('reports.view', (int) $r['project_id']); else require_perm('reports.view');
        $r['d'] = json_decode((string) $r['data'], true) ?: [];
        return $r;
    }

    public function index(): void
    {
        $p = reqi('project_id') ? $this->project(reqi('project_id'), 'reports.view') : null;
        if (!$p) require_perm('reports.view');
        $w = ['1=1']; $a = [];
        if ($p) { $w[] = 'r.project_id = ?'; $a[] = $p['id']; }
        else {
            $ids = Perm::projectIds('reports.view');
            if ($ids !== null) $w[] = '(r.project_id IN (' . DB::in($ids) . ') OR (r.project_id IS NULL AND r.generated_by = ' . uid() . '))';
        }
        if ($t = req('type')) { $w[] = 'r.report_type = ?'; $a[] = $t; }
        if ($pt = req('period_type')) { $w[] = 'r.period_type = ?'; $a[] = $pt; }
        $rows = DB::all('SELECT r.id, r.report_type, r.project_id, r.period_type, r.period_start, r.period_end, r.title, r.status, r.is_demo, r.generated_by, r.generated_at FROM reports r WHERE ' . implode(' AND ', $w) . ' ORDER BY r.id DESC LIMIT 300', $a);
        $this->render('reports/index', ['rows' => $rows, 'p' => $p, 'tab' => 'reports', 'title' => _t('التقارير', 'Reports')]);
    }

    public function create(): void
    {
        $p = reqi('project_id') ? $this->project(reqi('project_id'), 'reports.generate') : null;
        if (!$p) require_perm('reports.generate');
        $ptype = in_array(req('period_type'), ['weekly', 'monthly', 'quarterly', 'annual'], true) ? req('period_type') : 'monthly';
        $ref = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) req('ref')) ? req('ref') : DB::today();
        [$from, $to] = Reports::period($ptype, $ref);
        $narr = ['achievements' => '', 'next_period' => '', 'decisions_required' => ''];
        if ($p) $narr = Reports::autoNarrative(Reports::project((int) $p['id'], $from, $to, $ptype));
        $this->render('reports/create', ['p' => $p, 'ptype' => $ptype, 'ref' => $ref, 'from' => $from, 'to' => $to, 'narr' => $narr, 'tab' => 'reports', 'title' => _t('إصدار تقرير', 'Issue report')]);
    }

    public function generate(): void
    {
        $type = (string) post('report_type');
        if (!in_array($type, Lang::enumKeys('report_type'), true)) back();
        $pid = $type === 'project' ? (int) post('project_id') : null;
        if ($pid) $this->project($pid, 'reports.generate'); else require_perm('reports.generate');
        $ptype = in_array(post('period_type'), ['weekly', 'monthly', 'quarterly', 'annual'], true) ? post('period_type') : 'monthly';
        $from = (string) post('period_start'); $to = (string) post('period_end');
        if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $from) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $to) || $to < $from) [$from, $to] = Reports::period($ptype);
        $id = Reports::issue($type, $pid, $ptype, $from, $to, [
            'achievements' => trim((string) post('achievements')) ?: null, 'next_period' => trim((string) post('next_period')) ?: null,
            'decisions_required' => trim((string) post('decisions_required')) ?: null, 'notes' => trim((string) post('notes')) ?: null,
            'portfolio_id' => (int) post('portfolio_id'), 'unit_id' => (int) post('unit_id'), 'include_demo' => post('include_demo') ? 1 : 0,
        ]);
        if (post('submit_now')) { $_GET['id'] = $id; $this->submit(); return; }
        flash('success', _t('تم إصدار التقرير وتجميد بياناته', 'Report issued (data frozen)'));
        redirect('reports/view', ['id' => $id]);
    }

    public function view(): void
    {
        $r = $this->load();
        $appr = Workflow::current('report', (int) $r['id']);
        $p = $r['project_id'] ? DB::row('SELECT * FROM projects WHERE id = ?', [$r['project_id']]) : null;
        $this->render('reports/view', ['r' => $r, 'p' => $p, 'appr' => $appr, 'title' => $r['title']]);
    }

    public function print(): void
    {
        $r = $this->load();
        require_perm('reports.export', $r['project_id'] ? (int) $r['project_id'] : null);
        Audit::log('report.print', 'report', $r['id']);
        View::render('reports/print', ['r' => $r, 'title' => $r['title']], 'print');
    }

    public function csv(): void
    {
        $r = $this->load();
        require_perm('reports.export', $r['project_id'] ? (int) $r['project_id'] : null);
        Audit::log('report.export', 'report', $r['id']);
        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="report-' . $r['id'] . '.csv"');
        echo Reports::csv($r);
        exit;
    }

    public function narrative(): void
    {
        $r = $this->load();
        require_perm('reports.generate', $r['project_id'] ? (int) $r['project_id'] : null);
        if (!in_array($r['status'], ['draft', 'returned'], true)) back();
        DB::update('reports', ['achievements' => trim((string) post('achievements')) ?: null, 'next_period' => trim((string) post('next_period')) ?: null, 'decisions_required' => trim((string) post('decisions_required')) ?: null, 'notes' => trim((string) post('notes')) ?: null], 'id = ?', [$r['id']]);
        Audit::log('report.narrative', 'report', $r['id']);
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('reports/view', ['id' => $r['id']]);
    }

    public function submit(): void
    {
        $r = $this->load();
        require_perm('reports.generate', $r['project_id'] ? (int) $r['project_id'] : null);
        if (!in_array($r['status'], ['draft', 'returned'], true)) back();
        DB::update('reports', ['status' => 'submitted'], 'id = ?', [$r['id']]);
        $p = $r['project_id'] ? DB::row('SELECT * FROM projects WHERE id = ?', [$r['project_id']]) : null;
        $res = Workflow::start('report', (int) $r['id'], _t('تقرير: ', 'Report: ') . $r['title'], ['project_id' => $r['project_id'], 'unit_id' => $p['owner_unit_id'] ?? null, 'category_id' => $p['category_id'] ?? null]);
        flash('success', $res === 'approved' ? _t('تم اعتماد التقرير ونشره', 'Report approved') : _t('تم إرسال التقرير للاعتماد', 'Report submitted'));
        redirect('reports/view', ['id' => $r['id']]);
    }

    public function delete(): void
    {
        $r = $this->load();
        require_perm('reports.generate', $r['project_id'] ? (int) $r['project_id'] : null);
        if ($r['status'] !== 'draft') { flash('error', _t('لا يمكن حذف تقرير مُرسل أو معتمد – التقارير المعتمدة محفوظة كما صدرت', 'Submitted/approved reports are immutable')); back(); }
        DB::delete('reports', 'id = ?', [$r['id']]);
        Audit::log('report.delete', 'report', $r['id']);
        redirect('reports/index', $r['project_id'] ? ['project_id' => $r['project_id']] : []);
    }
}
