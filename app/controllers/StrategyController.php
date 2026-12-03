<?php
class StrategyController extends Controller
{
    public function index(): void
    {
        if (!can('portfolios.view') && !can('strategy.manage')) require_perm('portfolios.view');
        $objs = DB::all('SELECT * FROM strategic_objectives WHERE is_active = 1 ORDER BY code');
        $flt = Perm::projectFilter('p');
        $rows = [];
        foreach ($objs as $o) {
            $ps = DB::all("SELECT p.*, po.contribution FROM project_objectives po JOIN projects p ON p.id = po.project_id WHERE po.objective_id = ? AND $flt AND p.status <> 'cancelled' ORDER BY p.code", [$o['id']]);
            $accepted = $ps ? DB::all("SELECT d.name, d.accepted_at, p.name_ar pname FROM deliverables d JOIN projects p ON p.id = d.project_id WHERE d.status = 'accepted' AND d.project_id IN (" . DB::in(array_column($ps, 'id')) . ') ORDER BY d.accepted_at DESC LIMIT 5') : [];
            $rows[] = ['o' => $o, 'ps' => $ps, 'agg' => Progress::aggregate($ps), 'kpis' => DB::all('SELECT * FROM kpis WHERE objective_id = ?', [$o['id']]), 'accepted' => $accepted];
        }
        $this->render('strategy/index', ['rows' => $rows, 'title' => _t('الأهداف الاستراتيجية', 'Strategic objectives')]);
    }
}
