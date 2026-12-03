<?php
/**
 * Report builder. Every issued report stores a frozen JSON snapshot so it never changes afterwards.
 */
class Reports
{
    public static function period(string $type, ?string $ref = null): array
    {
        $t = strtotime($ref ?: DB::today());
        switch ($type) {
            case 'weekly': return [date('Y-m-d', strtotime('-6 days', $t)), date('Y-m-d', $t)];
            case 'quarterly':
                $q = (int) ceil(date('n', $t) / 3); $y = date('Y', $t);
                $s = sprintf('%s-%02d-01', $y, ($q - 1) * 3 + 1);
                return [$s, date('Y-m-t', strtotime($s . ' +2 months'))];
            case 'annual': return [date('Y-01-01', $t), date('Y-12-31', $t)];
            default: return [date('Y-m-01', $t), date('Y-m-t', $t)];
        }
    }

    public static function nextPeriodEnd(string $type, string $end): string
    {
        $m = ['weekly' => '+7 days', 'monthly' => '+1 month', 'quarterly' => '+3 months', 'annual' => '+1 year'][$type] ?? '+1 month';
        return date('Y-m-d', strtotime($end . ' ' . $m));
    }

    /** Full periodic project report data */
    public static function project(int $pid, string $from, string $to, string $ptype = 'monthly'): array
    {
        Progress::recalcProject($pid);
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
        $phase = $p['phase_id'] ? DB::row('SELECT * FROM lifecycle_phases WHERE id = ?', [$p['phase_id']]) : null;
        $ms = DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date, id', [$pid]);
        $dl = DB::all('SELECT * FROM deliverables WHERE project_id = ? ORDER BY sort, due_date, id', [$pid]);
        $byMs = []; $unassigned = [];
        foreach ($dl as $d) {
            $row = ['name' => $d['name'], 'weight' => (float) $d['weight'], 'due' => $d['due_date'], 'status' => $d['status'], 'planned' => (float) $d['progress_planned'], 'actual' => (float) $d['progress_actual'], 'approved' => $d['status'] === 'accepted' ? 100 : 0, 'accepted_at' => $d['accepted_at'], 'owner' => user_name((int) $d['owner_id']), 'late' => $d['due_date'] && $d['due_date'] < $to && $d['status'] !== 'accepted'];
            if ($d['milestone_id']) $byMs[$d['milestone_id']][] = $row; else $unassigned[] = $row;
        }
        $msOut = [];
        foreach ($ms as $m) {
            $msOut[] = ['name' => $m['name'], 'weight' => (float) $m['weight'], 'planned_date' => $m['planned_date'], 'actual_date' => $m['actual_date'], 'status' => $m['status'], 'planned' => (float) $m['progress_planned'], 'actual' => (float) $m['progress_actual'], 'approved' => (float) $m['progress_approved'], 'deliverables' => $byMs[$m['id']] ?? []];
        }
        $nextEnd = self::nextPeriodEnd($ptype, $to);
        $fin = self::finance($pid);
        return [
            'kind' => 'project',
            'period' => ['type' => $ptype, 'from' => $from, 'to' => $to],
            'project' => [
                'id' => $pid, 'code' => $p['code'], 'name' => $p['name_ar'], 'name_en' => $p['name_en'], 'status' => $p['status'], 'health' => $p['health'],
                'phase' => $phase ? $phase['name_ar'] : null, 'manager' => user_name((int) $p['manager_id']), 'sponsor' => user_name((int) $p['sponsor_id']),
                'unit' => unit_name($p['owner_unit_id']), 'start' => $p['start_date'], 'end' => $p['end_date'], 'forecast' => $p['forecast_end'],
                'category' => lookup_name($p['category_id']),
            ],
            'progress' => ['planned' => (float) $p['progress_planned'], 'actual' => (float) $p['progress_actual'], 'approved' => (float) $p['progress_approved'], 'spi' => $p['spi'] !== null ? (float) $p['spi'] : null, 'gain' => Progress::periodGain('project', $pid, $from, $to), 'variance' => round((float) $p['progress_actual'] - (float) $p['progress_planned'], 2)],
            'milestones' => $msOut,
            'unassigned' => $unassigned,
            'tasks_done' => DB::all("SELECT name, actual_end, assignee_id FROM tasks WHERE project_id = ? AND status = 'done' AND actual_end BETWEEN ? AND ? ORDER BY actual_end DESC LIMIT 25", [$pid, $from, $to]),
            'tasks_next' => array_map(fn($t) => ['name' => $t['name'], 'end' => $t['end_date'], 'owner' => user_name((int) $t['assignee_id']), 'progress' => (float) $t['progress']], DB::all("SELECT * FROM tasks WHERE project_id = ? AND status <> 'done' AND start_date <= ? AND (end_date >= ? OR end_date IS NULL) AND id NOT IN (SELECT parent_id FROM tasks WHERE parent_id IS NOT NULL AND project_id = ?) ORDER BY end_date LIMIT 25", [$pid, $nextEnd, $to, $pid])),
            'overdue' => array_map(fn($t) => ['name' => $t['name'], 'end' => $t['end_date'], 'owner' => user_name((int) $t['assignee_id']), 'progress' => (float) $t['progress']], DB::all("SELECT * FROM tasks WHERE project_id = ? AND status <> 'done' AND end_date < ? ORDER BY end_date LIMIT 25", [$pid, $to])),
            'risks' => array_map(fn($r) => ['title' => $r['title'], 'score' => (int) $r['score'], 'status' => $r['status'], 'owner' => user_name((int) $r['owner_id']), 'plan' => $r['response_plan']], DB::all("SELECT * FROM risks WHERE project_id = ? AND status IN ('open','mitigating') ORDER BY score DESC LIMIT 10", [$pid])),
            'issues' => array_map(fn($r) => ['title' => $r['title'], 'priority' => $r['priority'], 'status' => $r['status'], 'owner' => user_name((int) $r['owner_id']), 'due' => $r['due_date']], DB::all("SELECT * FROM issues WHERE project_id = ? AND status <> 'resolved' ORDER BY id DESC LIMIT 10", [$pid])),
            'changes' => array_map(fn($r) => ['ref' => $r['ref_no'], 'title' => $r['title'], 'type' => $r['change_type'], 'status' => $r['status'], 'days' => (int) $r['impact_schedule_days'], 'cost' => (float) $r['impact_cost']], DB::all('SELECT * FROM change_requests WHERE project_id = ? AND created_at BETWEEN ? AND ? ORDER BY id DESC', [$pid, $from . ' 00:00:00', $to . ' 23:59:59'])),
            'pending_approvals' => DB::all("SELECT entity_type, title, submitted_at FROM approvals WHERE project_id = ? AND status = 'pending'", [$pid]),
            'finance' => $fin,
            'generated_at' => DB::now(),
            'generated_by' => user_name(uid()),
        ];
    }

    public static function finance(int $pid): array
    {
        $p = DB::row('SELECT budget_approved, budget_estimated, progress_actual FROM projects WHERE id = ?', [$pid]);
        $sum = fn($t) => (float) DB::val('SELECT COALESCE(SUM(amount),0) FROM costs WHERE project_id = ? AND cost_type = ?', [$pid, $t]);
        $committed = $sum('commitment'); $spent = $sum('expense'); $paid = $sum('payment');
        $bac = (float) $p['budget_approved'];
        $ev = $bac * (float) $p['progress_actual'] / 100;
        $ac = $spent + $paid;
        return ['estimated' => (float) $p['budget_estimated'], 'approved' => $bac, 'committed' => $committed, 'spent' => $spent, 'paid' => $paid, 'actual_cost' => $ac, 'remaining' => $bac - $ac, 'ev' => round($ev, 2), 'cpi' => $ac > 0 ? round($ev / $ac, 3) : null, 'burn' => $bac > 0 ? round(100 * $ac / $bac, 1) : 0];
    }

    /** Organisation-wide milestones & deliverables monitoring report (DGA requirement 4) */
    public static function milestones(array $pids, string $from, string $to, string $ptype): array
    {
        $out = [];
        foreach ($pids as $pid) {
            Progress::recalcProject((int) $pid);
            $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
            $ms = [];
            foreach (DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date, id', [$pid]) as $m) {
                $ds = [];
                foreach (DB::all('SELECT * FROM deliverables WHERE milestone_id = ? ORDER BY sort, due_date, id', [$m['id']]) as $d) {
                    $ds[] = ['name' => $d['name'], 'weight' => (float) $d['weight'], 'due' => $d['due_date'], 'status' => $d['status'], 'planned' => (float) $d['progress_planned'], 'actual' => (float) $d['progress_actual'], 'approved' => $d['status'] === 'accepted' ? 100 : 0];
                }
                $ms[] = ['name' => $m['name'], 'weight' => (float) $m['weight'], 'planned_date' => $m['planned_date'], 'actual_date' => $m['actual_date'], 'status' => $m['status'], 'planned' => (float) $m['progress_planned'], 'actual' => (float) $m['progress_actual'], 'approved' => (float) $m['progress_approved'], 'deliverables' => $ds];
            }
            $out[] = ['id' => (int) $pid, 'code' => $p['code'], 'name' => $p['name_ar'], 'manager' => user_name((int) $p['manager_id']), 'unit' => unit_name($p['owner_unit_id']), 'health' => $p['health'], 'status' => $p['status'], 'planned' => (float) $p['progress_planned'], 'actual' => (float) $p['progress_actual'], 'approved' => (float) $p['progress_approved'], 'milestones' => $ms];
        }
        $totMs = 0; $achMs = 0; $totD = 0; $accD = 0; $lateD = 0;
        foreach ($out as $p) foreach ($p['milestones'] as $m) { $totMs++; if ($m['status'] === 'achieved') $achMs++; foreach ($m['deliverables'] as $d) { $totD++; if ($d['status'] === 'accepted') $accD++; if ($d['due'] && $d['due'] < $to && $d['status'] !== 'accepted') $lateD++; } }
        return ['kind' => 'milestones', 'period' => ['type' => $ptype, 'from' => $from, 'to' => $to], 'projects' => $out, 'summary' => compact('totMs', 'achMs', 'totD', 'accD', 'lateD'), 'generated_at' => DB::now(), 'generated_by' => user_name(uid())];
    }

    /** Generic tabular report types */
    public static function generic(string $type, array $pids, string $from, string $to, string $ptype): array
    {
        $in = DB::in($pids);
        $projects = $pids ? DB::all("SELECT * FROM projects WHERE id IN ($in) ORDER BY code") : [];
        $agg = Progress::aggregate($projects);
        $kpis = []; $tables = [];
        $prow = fn($p) => [$p['code'], $p['name_ar'], unit_name($p['owner_unit_id']), user_name((int) $p['manager_id']), st('project_status', $p['status']), st('health', $p['health']), fmt_pct($p['progress_planned']), fmt_pct($p['progress_actual']), fmt_pct($p['progress_approved']), fmt_date($p['end_date']), fmt_date($p['forecast_end'])];
        $pcols = [_t('الرمز', 'Code'), _t('المشروع', 'Project'), _t('الإدارة', 'Unit'), _t('مدير المشروع', 'PM'), _t('الحالة', 'Status'), _t('المؤشر', 'Health'), _t('المخطط', 'Planned'), _t('الفعلي', 'Actual'), _t('المعتمد', 'Approved'), _t('تاريخ الانتهاء', 'End'), _t('المتوقع', 'Forecast')];
        switch ($type) {
            case 'executive':
            case 'portfolio':
                $kpis = [[_t('عدد المشاريع', 'Projects'), count($projects)], [_t('الإنجاز المخطط', 'Planned'), fmt_pct($agg['planned'])], [_t('الإنجاز الفعلي', 'Actual'), fmt_pct($agg['actual'])], [_t('الإنجاز المعتمد', 'Approved'), fmt_pct($agg['approved'])],
                    [_t('متعثرة', 'Off track'), count(array_filter($projects, fn($p) => $p['health'] === 'red'))], [_t('تحتاج انتباه', 'At risk'), count(array_filter($projects, fn($p) => $p['health'] === 'amber'))],
                    [_t('الميزانية المعتمدة', 'Approved budget'), fmt_money(array_sum(array_column($projects, 'budget_approved')))], [_t('المصروف الفعلي', 'Actual cost'), fmt_money($pids ? DB::val("SELECT COALESCE(SUM(amount),0) FROM costs WHERE project_id IN ($in) AND cost_type IN ('expense','payment')") : 0)]];
                if ($type === 'portfolio') {
                    $rows = [];
                    foreach (DB::all('SELECT * FROM portfolios ORDER BY id') as $pf) {
                        $ps = array_filter($projects, fn($p) => (int) $p['portfolio_id'] === (int) $pf['id'] || in_array((int) $p['program_id'], array_map('intval', DB::col('SELECT id FROM programs WHERE portfolio_id = ?', [$pf['id']])), true));
                        $a = Progress::aggregate($ps);
                        $rows[] = [$pf['name_ar'], count($ps), fmt_pct($a['planned']), fmt_pct($a['actual']), fmt_pct($a['approved']), count(array_filter($ps, fn($p) => $p['health'] === 'red'))];
                    }
                    $tables[] = ['title' => _t('المحافظ', 'Portfolios'), 'columns' => [_t('المحفظة', 'Portfolio'), _t('المشاريع', 'Projects'), _t('المخطط', 'Planned'), _t('الفعلي', 'Actual'), _t('المعتمد', 'Approved'), _t('متعثرة', 'Off track')], 'rows' => $rows];
                    $rows = [];
                    foreach (DB::all('SELECT * FROM programs ORDER BY id') as $pg) {
                        $ps = array_filter($projects, fn($p) => (int) $p['program_id'] === (int) $pg['id']);
                        $a = Progress::aggregate($ps);
                        $rows[] = [$pg['name_ar'], count($ps), fmt_pct($a['planned']), fmt_pct($a['actual']), fmt_pct($a['approved'])];
                    }
                    $tables[] = ['title' => _t('البرامج', 'Programs'), 'columns' => [_t('البرنامج', 'Program'), _t('المشاريع', 'Projects'), _t('المخطط', 'Planned'), _t('الفعلي', 'Actual'), _t('المعتمد', 'Approved')], 'rows' => $rows];
                }
                $tables[] = ['title' => _t('حالة المشاريع', 'Project status'), 'columns' => $pcols, 'rows' => array_map($prow, $projects)];
                if ($type === 'executive') {
                    $tables[] = ['title' => _t('القرارات والاعتمادات المطلوبة', 'Decisions & approvals required'), 'columns' => [_t('النوع', 'Type'), _t('الموضوع', 'Subject'), _t('تاريخ التقديم', 'Submitted')], 'rows' => array_map(fn($a) => [st('entity_type', $a['entity_type']), $a['title'], fmt_date($a['submitted_at'])], $pids ? DB::all("SELECT * FROM approvals WHERE status = 'pending' AND (project_id IN ($in) OR project_id IS NULL) ORDER BY submitted_at") : [])];
                    $tables[] = ['title' => _t('المخاطر الحرجة', 'Critical risks'), 'columns' => [_t('المشروع', 'Project'), _t('الخطر', 'Risk'), _t('الدرجة', 'Score'), _t('المسؤول', 'Owner')], 'rows' => array_map(fn($r) => [$r['pname'], $r['title'], $r['score'], user_name((int) $r['owner_id'])], $pids ? DB::all("SELECT r.*, p.name_ar AS pname FROM risks r JOIN projects p ON p.id = r.project_id WHERE r.project_id IN ($in) AND r.status IN ('open','mitigating') AND r.score >= 12 ORDER BY r.score DESC LIMIT 15") : [])];
                }
                break;
            case 'stalled':
                $st = array_filter($projects, fn($p) => $p['health'] === 'red' || ($p['end_date'] && $p['end_date'] < DB::today() && !in_array($p['status'], ['completed', 'closed'], true)) || ($p['last_update_at'] && strtotime($p['last_update_at']) < strtotime('-30 days')));
                $kpis = [[_t('مشاريع متعثرة', 'Stalled projects'), count($st)], [_t('من إجمالي', 'Out of'), count($projects)]];
                $tables[] = ['title' => _t('المشاريع المتعثرة', 'Stalled projects'), 'columns' => array_merge($pcols, [_t('الانحراف', 'Variance'), _t('آخر تحديث', 'Last update')]), 'rows' => array_map(fn($p) => array_merge($prow($p), [fmt_pct($p['progress_actual'] - $p['progress_planned']), fmt_date($p['last_update_at'])]), $st)];
                break;
            case 'financial':
                $rows = []; $tb = 0; $ta = 0;
                foreach ($projects as $p) { $f = self::finance((int) $p['id']); $tb += $f['approved']; $ta += $f['actual_cost']; $rows[] = [$p['code'], $p['name_ar'], fmt_money($f['estimated']), fmt_money($f['approved']), fmt_money($f['committed']), fmt_money($f['actual_cost']), fmt_money($f['remaining']), $f['burn'] . '%', $f['cpi'] ?? '—']; }
                $kpis = [[_t('الميزانيات المعتمدة', 'Approved budgets'), fmt_money($tb)], [_t('التكلفة الفعلية', 'Actual cost'), fmt_money($ta)], [_t('نسبة الصرف', 'Burn rate'), $tb > 0 ? fmt_pct(100 * $ta / $tb) : '—']];
                $tables[] = ['title' => _t('الأداء المالي للمشاريع', 'Project financial performance'), 'columns' => [_t('الرمز', 'Code'), _t('المشروع', 'Project'), _t('التقديرية', 'Estimated'), _t('المعتمدة', 'Approved'), _t('الالتزامات', 'Commitments'), _t('الفعلي', 'Actual'), _t('المتبقي', 'Remaining'), _t('الصرف', 'Burn'), 'CPI'], 'rows' => $rows];
                break;
            case 'risks':
                $risks = $pids ? DB::all("SELECT r.*, p.name_ar AS pname FROM risks r JOIN projects p ON p.id = r.project_id WHERE r.project_id IN ($in) AND r.status IN ('open','mitigating') ORDER BY r.score DESC") : [];
                $issues = $pids ? DB::all("SELECT i.*, p.name_ar AS pname FROM issues i JOIN projects p ON p.id = i.project_id WHERE i.project_id IN ($in) AND i.status <> 'resolved' ORDER BY i.id DESC") : [];
                $kpis = [[_t('مخاطر مفتوحة', 'Open risks'), count($risks)], [_t('مخاطر حرجة (≥15)', 'Critical (≥15)'), count(array_filter($risks, fn($r) => $r['score'] >= 15))], [_t('مشكلات مفتوحة', 'Open issues'), count($issues)]];
                $tables[] = ['title' => _t('سجل المخاطر', 'Risk register'), 'columns' => [_t('المشروع', 'Project'), _t('الخطر', 'Risk'), _t('الاحتمالية', 'P'), _t('الأثر', 'I'), _t('الدرجة', 'Score'), _t('الاستجابة', 'Response'), _t('المسؤول', 'Owner'), _t('الحالة', 'Status')], 'rows' => array_map(fn($r) => [$r['pname'], $r['title'], $r['probability'], $r['impact'], $r['score'], st('risk_strategy', (string) $r['response_strategy']), user_name((int) $r['owner_id']), st('risk_status', $r['status'])], $risks)];
                $tables[] = ['title' => _t('سجل المشكلات', 'Issue log'), 'columns' => [_t('المشروع', 'Project'), _t('المشكلة', 'Issue'), _t('الأولوية', 'Priority'), _t('المسؤول', 'Owner'), _t('الحالة', 'Status'), _t('الموعد', 'Due')], 'rows' => array_map(fn($r) => [$r['pname'], $r['title'], st('priority', $r['priority']), user_name((int) $r['owner_id']), st('issue_status', $r['status']), fmt_date($r['due_date'])], $issues)];
                break;
            case 'teams':
                $rows = [];
                foreach ($pids ? DB::all("SELECT t.assignee_id, COUNT(*) n, SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) done, SUM(CASE WHEN t.status <> 'done' AND t.end_date < ? THEN 1 ELSE 0 END) late, SUM(CASE WHEN t.status <> 'done' THEN t.est_hours ELSE 0 END) hrs FROM tasks t WHERE t.project_id IN ($in) AND t.assignee_id IS NOT NULL GROUP BY t.assignee_id ORDER BY n DESC", [DB::today()]) : [] as $r) {
                    $rows[] = [user_name((int) $r['assignee_id']), unit_name((int) (Cache::user((int) $r['assignee_id'])['unit_id'] ?? 0)), $r['n'], $r['done'], $r['late'], fmt_pct($r['n'] ? 100 * $r['done'] / $r['n'] : 0), fmt_num($r['hrs'])];
                }
                $tables[] = ['title' => _t('أداء أعضاء الفرق وعبء العمل', 'Team performance & workload'), 'columns' => [_t('الموظف', 'Employee'), _t('الإدارة', 'Unit'), _t('المهام', 'Tasks'), _t('المنجزة', 'Done'), _t('المتأخرة', 'Late'), _t('نسبة الإنجاز', 'Completion'), _t('ساعات متبقية', 'Hours left')], 'rows' => $rows];
                break;
            case 'governance':
                $rows = [];
                foreach ($projects as $p) {
                    $charter = DB::val('SELECT status FROM project_charters WHERE project_id = ?', [$p['id']]) ?: '—';
                    $reports = (int) DB::val("SELECT COUNT(*) FROM reports WHERE project_id = ? AND report_type = 'project' AND generated_at >= ?", [$p['id'], date('Y-m-d', strtotime('-35 days'))]);
                    $rows[] = [$p['code'], $p['name_ar'], $charter === '—' ? '—' : st('charter_status', $charter), st('plan_status', $p['plan_status']), DB::val('SELECT COUNT(*) FROM baselines WHERE project_id = ?', [$p['id']]) ? '✓' : '✗', $reports ? '✓' : '✗', fmt_date($p['last_update_at']), (int) DB::val("SELECT COUNT(*) FROM risks WHERE project_id = ?", [$p['id']])];
                }
                $tables[] = ['title' => _t('التزام المشاريع بمتطلبات الحوكمة', 'Governance compliance per project'), 'columns' => [_t('الرمز', 'Code'), _t('المشروع', 'Project'), _t('الميثاق', 'Charter'), _t('الخطة', 'Plan'), _t('خط أساسي', 'Baseline'), _t('تقرير خلال 35 يوم', 'Report ≤35d'), _t('آخر تحديث', 'Last update'), _t('سجل المخاطر', 'Risks logged')], 'rows' => $rows];
                $tables[] = ['title' => _t('الاعتمادات المعلقة', 'Pending approvals'), 'columns' => [_t('النوع', 'Type'), _t('الموضوع', 'Subject'), _t('منذ', 'Since')], 'rows' => array_map(fn($a) => [st('entity_type', $a['entity_type']), $a['title'], fmt_date($a['submitted_at'])], DB::all("SELECT * FROM approvals WHERE status = 'pending' ORDER BY submitted_at"))];
                break;
            case 'dga':
                $res = Compliance::evaluate();
                foreach ($res as $code => $r) {
                    $kpis[] = [$r['req']['code'] . ' – ' . _t('النتيجة', 'score'), $r['score'] . '%'];
                    $tables[] = ['title' => $r['req']['code'] . ': ' . $r['req']['title'], 'columns' => [_t('الفحص', 'Check'), _t('القيمة', 'Value'), _t('النتيجة', 'Result')], 'rows' => array_map(fn($c) => [$c['label'], $c['value'], $c['pass'] ? '✓' : '✗'], $r['checks'])];
                }
                break;
        }
        return ['kind' => 'generic', 'type' => $type, 'period' => ['type' => $ptype, 'from' => $from, 'to' => $to], 'kpis' => $kpis, 'tables' => $tables, 'generated_at' => DB::now(), 'generated_by' => user_name(uid())];
    }

    /** Create & store a frozen report. Returns report id. */
    public static function issue(string $type, ?int $pid, string $ptype, string $from, string $to, array $narr = []): int
    {
        if ($type === 'project') {
            $data = self::project((int) $pid, $from, $to, $ptype);
            $title = st('period_type', $ptype) . ' – ' . $data['project']['name'] . ' (' . $from . ' → ' . $to . ')';
            $isDemo = (int) DB::val('SELECT is_demo FROM projects WHERE id = ?', [$pid]);
        } else {
            $ids = Perm::projectIds('reports.view');
            $q = "SELECT p.id FROM projects p WHERE p.status <> 'cancelled'" . ($ids === null ? '' : ' AND p.id IN (' . DB::in($ids) . ')');
            if (!empty($narr['portfolio_id'])) $q .= ' AND (p.portfolio_id = ' . (int) $narr['portfolio_id'] . ' OR p.program_id IN (SELECT id FROM programs WHERE portfolio_id = ' . (int) $narr['portfolio_id'] . '))';
            if (!empty($narr['unit_id'])) $q .= ' AND p.owner_unit_id IN (' . DB::in(Cache::unitSubtree((int) $narr['unit_id'])) . ')';
            $q .= ' AND p.is_demo = ' . (!empty($narr['include_demo']) ? 'p.is_demo' : '0');
            $pids = array_map('intval', DB::col($q . ' ORDER BY p.code'));
            $data = $type === 'milestones' ? self::milestones($pids, $from, $to, $ptype) : self::generic($type, $pids, $from, $to, $ptype);
            $title = st('report_type', $type) . ' – ' . st('period_type', $ptype) . ' (' . $from . ' → ' . $to . ')';
            $isDemo = !empty($narr['include_demo']) && (int) DB::val('SELECT COUNT(*) FROM projects WHERE is_demo = 1 AND id IN (' . DB::in($pids) . ')') > 0 ? 1 : 0;
        }
        $id = DB::insert('reports', [
            'report_type' => $type, 'project_id' => $pid, 'period_type' => $ptype, 'period_start' => $from, 'period_end' => $to, 'title' => $title,
            'achievements' => $narr['achievements'] ?? null, 'next_period' => $narr['next_period'] ?? null, 'decisions_required' => $narr['decisions_required'] ?? null, 'notes' => $narr['notes'] ?? null,
            'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'status' => 'draft', 'is_demo' => $isDemo, 'generated_by' => uid() ?: null, 'generated_at' => DB::now(),
        ]);
        Audit::log('report.issue', 'report', $id, ['type' => $type, 'project' => $pid]);
        return $id;
    }

    /** Auto-drafted narrative text for a project report */
    public static function autoNarrative(array $d): array
    {
        $ach = [];
        foreach ($d['tasks_done'] as $t) $ach[] = '• ' . $t['name'];
        foreach ($d['milestones'] as $m) foreach ($m['deliverables'] as $x) if ($x['accepted_at'] && $x['accepted_at'] >= $d['period']['from']) $ach[] = '• ' . _t('قبول المخرج: ', 'Deliverable accepted: ') . $x['name'];
        $next = array_map(fn($t) => '• ' . $t['name'] . ' (' . $t['end'] . ')', array_slice($d['tasks_next'], 0, 10));
        $dec = array_map(fn($a) => '• ' . st('entity_type', $a['entity_type']) . ': ' . $a['title'], $d['pending_approvals']);
        return ['achievements' => implode("\n", $ach), 'next_period' => implode("\n", $next), 'decisions_required' => implode("\n", $dec)];
    }

    public static function csv(array $r): string
    {
        $d = json_decode($r['data'], true);
        $f = fopen('php://temp', 'r+');
        fwrite($f, "\xEF\xBB\xBF");
        fputcsv($f, [$r['title']]);
        fputcsv($f, [_t('تاريخ الإصدار', 'Issued'), $r['generated_at']]);
        if ($d['kind'] === 'project' || $d['kind'] === 'milestones') {
            $projects = $d['kind'] === 'project' ? [array_merge($d['project'], $d['progress'], ['milestones' => $d['milestones']])] : $d['projects'];
            fputcsv($f, [_t('المشروع', 'Project'), _t('المعلم', 'Milestone'), _t('المخرج', 'Deliverable'), _t('الوزن', 'Weight'), _t('التاريخ', 'Date'), _t('الحالة', 'Status'), _t('المخطط %', 'Planned %'), _t('الفعلي %', 'Actual %'), _t('المعتمد %', 'Approved %')]);
            foreach ($projects as $p) {
                fputcsv($f, [$p['name'], '', '', '', '', st('health', $p['health']), $p['planned'], $p['actual'], $p['approved']]);
                foreach ($p['milestones'] as $m) {
                    fputcsv($f, [$p['name'], $m['name'], '', $m['weight'], $m['planned_date'], st('ms_status', $m['status']), $m['planned'], $m['actual'], $m['approved']]);
                    foreach ($m['deliverables'] as $x) fputcsv($f, [$p['name'], $m['name'], $x['name'], $x['weight'], $x['due'], st('dlv_status', $x['status']), $x['planned'], $x['actual'], $x['approved']]);
                }
            }
        } else {
            foreach ($d['kpis'] as $k) fputcsv($f, $k);
            foreach ($d['tables'] as $t) { fputcsv($f, []); fputcsv($f, [$t['title']]); fputcsv($f, $t['columns']); foreach ($t['rows'] as $row) fputcsv($f, $row); }
        }
        rewind($f);
        return stream_get_contents($f);
    }
}
