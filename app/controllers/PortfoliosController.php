<?php
class PortfoliosController extends Controller
{
    public function index(): void
    {
        require_perm('portfolios.view');
        $flt = Perm::projectFilter('p');
        $all = DB::all("SELECT p.* FROM projects p WHERE $flt AND p.status <> 'cancelled'");
        $portfolios = DB::all('SELECT * FROM portfolios ORDER BY code');
        $programs = DB::all('SELECT * FROM programs ORDER BY code');
        $rows = [];
        foreach ($portfolios as $pf) {
            $progIds = array_map('intval', array_column(array_filter($programs, fn($g) => (int) $g['portfolio_id'] === (int) $pf['id']), 'id'));
            $ps = array_filter($all, fn($p) => (int) $p['portfolio_id'] === (int) $pf['id'] || in_array((int) $p['program_id'], $progIds, true));
            $rows[] = ['pf' => $pf, 'agg' => Progress::aggregate($ps), 'n' => count($ps), 'red' => count(array_filter($ps, fn($p) => $p['health'] === 'red')), 'budget' => array_sum(array_column($ps, 'budget_approved')),
                'programs' => array_map(fn($g) => ['g' => $g, 'ps' => $x = array_filter($all, fn($p) => (int) $p['program_id'] === (int) $g['id']), 'agg' => Progress::aggregate($x)], array_filter($programs, fn($g) => (int) $g['portfolio_id'] === (int) $pf['id']))];
        }
        $loose = array_filter($all, fn($p) => !$p['portfolio_id'] && !$p['program_id']);
        $this->render('portfolios/index', ['rows' => $rows, 'loose' => $loose, 'title' => _t('المحافظ والبرامج', 'Portfolios & programs')]);
    }

    public function view(): void
    {
        require_perm('portfolios.view');
        $pf = DB::row('SELECT * FROM portfolios WHERE id = ?', [reqi('id')]);
        if (!$pf) redirect('portfolios/index');
        $flt = Perm::projectFilter('p');
        $ps = DB::all("SELECT p.* FROM projects p LEFT JOIN programs g ON g.id = p.program_id WHERE $flt AND (p.portfolio_id = ? OR g.portfolio_id = ?) ORDER BY p.code", [$pf['id'], $pf['id']]);
        $this->render('portfolios/view', ['kind' => 'portfolio', 'x' => $pf, 'ps' => $ps, 'agg' => Progress::aggregate(array_filter($ps, fn($p) => $p['status'] !== 'cancelled')), 'series' => Progress::series('portfolio', (int) $pf['id'], 180), 'title' => ln($pf)]);
    }

    public function program(): void
    {
        require_perm('portfolios.view');
        $g = DB::row('SELECT * FROM programs WHERE id = ?', [reqi('id')]);
        if (!$g) redirect('portfolios/index');
        $flt = Perm::projectFilter('p');
        $ps = DB::all("SELECT p.* FROM projects p WHERE $flt AND p.program_id = ? ORDER BY p.code", [$g['id']]);
        $this->render('portfolios/view', ['kind' => 'program', 'x' => $g, 'ps' => $ps, 'agg' => Progress::aggregate(array_filter($ps, fn($p) => $p['status'] !== 'cancelled')), 'series' => Progress::series('program', (int) $g['id'], 180), 'title' => ln($g)]);
    }
}
