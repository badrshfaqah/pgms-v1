<?php
class DashboardController extends Controller
{
    private function filters(): array
    {
        $from = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) req('from')) ? req('from') : date('Y-m-d', strtotime('-30 days'));
        $to = preg_match('/^\d{4}-\d{2}-\d{2}$/', (string) req('to')) ? req('to') : DB::today();
        $w = [Perm::projectFilter('p'), "p.status <> 'cancelled'"]; $a = [];
        if ($u = reqi('unit_id')) $w[] = 'p.owner_unit_id IN (' . DB::in(Cache::unitSubtree($u)) . ')';
        if ($pf = reqi('portfolio_id')) { $w[] = '(p.portfolio_id = ? OR p.program_id IN (SELECT id FROM programs WHERE portfolio_id = ?))'; array_push($a, $pf, $pf); }
        if ($c = reqi('category_id')) { $w[] = 'p.category_id = ?'; $a[] = $c; }
        if (!req('demo') && !DB::val('SELECT COUNT(*) FROM projects WHERE is_demo = 0')) { /* only demo data exists: show it */ }
        elseif (!req('demo')) $w[] = 'p.is_demo = 0';
        $projects = DB::all('SELECT p.* FROM projects p WHERE ' . implode(' AND ', $w) . ' ORDER BY p.code', $a);
        return [$projects, $from, $to];
    }

    public function executive(): void
    {
        require_perm('dashboard.executive');
        [$projects, $from, $to] = $this->filters();
        $ids = array_column($projects, 'id'); $in = DB::in($ids);
        $active = array_filter($projects, fn($p) => !in_array($p['status'], ['closed', 'completed'], true));
        $agg = Progress::aggregate($active);
        $budget = array_sum(array_column($projects, 'budget_approved'));
        $actual = $ids ? (float) DB::val("SELECT COALESCE(SUM(amount),0) FROM costs WHERE project_id IN ($in) AND cost_type IN ('expense','payment')") : 0;
        $committed = $ids ? (float) DB::val("SELECT COALESCE(SUM(amount),0) FROM costs WHERE project_id IN ($in) AND cost_type = 'commitment'") : 0;
        $risks = $ids ? DB::all("SELECT r.*, p.name_ar pname FROM risks r JOIN projects p ON p.id = r.project_id WHERE r.project_id IN ($in) AND r.status IN ('open','mitigating') AND r.score >= 12 ORDER BY r.score DESC LIMIT 8") : [];
        $decisions = DB::all("SELECT a.* FROM approvals a WHERE a.status = 'pending' AND (a.project_id IN ($in) OR a.project_id IS NULL) AND a.entity_type IN ('request','change','closure','charter') ORDER BY a.submitted_at LIMIT 10");
        $byPortfolio = [];
        foreach (DB::all('SELECT * FROM portfolios ORDER BY code') as $pf) {
            $ps = array_filter($active, fn($p) => (int) $p['portfolio_id'] === (int) $pf['id']);
            if ($ps) { $a = Progress::aggregate($ps); $byPortfolio[] = ['name' => ln($pf), 'planned' => $a['planned'], 'actual' => $a['actual'], 'approved' => $a['approved']]; }
        }
        $trend = Progress::series('org', 0, 180);
        $gains = [];
        foreach ($active as $p) $gains[] = ['p' => $p, 'gain' => Progress::periodGain('project', (int) $p['id'], $from, $to)];
        usort($gains, fn($a, $b) => $b['gain'] <=> $a['gain']);
        $msDue = $ids ? DB::all("SELECT m.*, p.name_ar pname FROM milestones m JOIN projects p ON p.id = m.project_id WHERE m.project_id IN ($in) AND m.status <> 'achieved' AND m.planned_date <= ? ORDER BY m.planned_date LIMIT 10", [date('Y-m-d', strtotime('+30 days'))]) : [];
        $byCat = [];
        foreach ($active as $p) { $k = lookup_name($p['category_id']); $byCat[$k] = ($byCat[$k] ?? 0) + 1; }
        $this->render('dashboard/executive', compact('projects', 'active', 'agg', 'budget', 'actual', 'committed', 'risks', 'decisions', 'byPortfolio', 'trend', 'gains', 'from', 'to', 'msDue', 'byCat') + ['title' => _t('لوحة الإدارة العليا', 'Executive dashboard')]);
    }

    public function pmo(): void
    {
        require_perm('dashboard.pmo');
        [$projects, $from, $to] = $this->filters();
        $active = array_values(array_filter($projects, fn($p) => in_array($p['status'], ['planning', 'active', 'on_hold'], true)));
        $ids = array_column($active, 'id'); $in = DB::in($ids);
        $stale = (int) Settings::get('stale_days', 14);
        $quality = [];
        foreach ($active as $p) {
            $iss = [];
            $pid = (int) $p['id'];
            if (!$p['last_update_at'] || strtotime($p['last_update_at']) < strtotime("-$stale days")) $iss[] = _t('غير محدَّث منذ أكثر من ', 'Not updated for > ') . $stale . _t(' يومًا', ' days');
            if (DB::val('SELECT status FROM project_charters WHERE project_id = ?', [$pid]) !== 'approved') $iss[] = _t('الميثاق غير معتمد', 'Charter not approved');
            if ($p['plan_status'] !== 'approved') $iss[] = _t('الخطة غير معتمدة', 'Plan not approved');
            if (!DB::val('SELECT COUNT(*) FROM baselines WHERE project_id = ?', [$pid])) $iss[] = _t('لا يوجد خط أساسي', 'No baseline');
            $msc = (int) DB::val('SELECT COUNT(*) FROM milestones WHERE project_id = ?', [$pid]);
            if (!$msc) $iss[] = _t('لا توجد معالم', 'No milestones');
            elseif (abs((float) DB::val('SELECT SUM(weight) FROM milestones WHERE project_id = ?', [$pid]) - 100) > 0.01) $iss[] = _t('أوزان المعالم ≠ 100', 'Milestone weights ≠ 100');
            if (DB::val('SELECT COUNT(*) FROM deliverables WHERE project_id = ? AND milestone_id IS NULL', [$pid])) $iss[] = _t('مخرجات بلا معلم', 'Deliverables without milestone');
            $nt = (int) DB::val('SELECT COUNT(*) FROM tasks WHERE project_id = ? AND (assignee_id IS NULL OR end_date IS NULL) AND id NOT IN (SELECT parent_id FROM tasks WHERE parent_id IS NOT NULL AND project_id = ?)', [$pid, $pid]);
            if ($nt) $iss[] = $nt . _t(' مهمة بلا مكلَّف أو تاريخ', ' tasks without assignee/date');
            if (!DB::val("SELECT COUNT(*) FROM reports WHERE project_id = ? AND report_type = 'project' AND generated_at >= ?", [$pid, date('Y-m-d', strtotime('-35 days'))])) $iss[] = _t('لم يصدر تقرير دوري خلال 35 يومًا', 'No periodic report in 35 days');
            if (!DB::val('SELECT COUNT(*) FROM risks WHERE project_id = ?', [$pid])) $iss[] = _t('سجل المخاطر فارغ', 'Empty risk register');
            $quality[] = ['p' => $p, 'issues' => $iss, 'score' => max(0, 100 - count($iss) * 10)];
        }
        usort($quality, fn($a, $b) => $a['score'] <=> $b['score']);
        $dqScore = $quality ? round(array_sum(array_column($quality, 'score')) / count($quality)) : 100;
        $lateMs = $ids ? DB::all("SELECT m.*, p.name_ar pname FROM milestones m JOIN projects p ON p.id = m.project_id WHERE m.project_id IN ($in) AND m.status = 'delayed' ORDER BY m.planned_date") : [];
        $lateD = $ids ? DB::all("SELECT d.*, p.name_ar pname FROM deliverables d JOIN projects p ON p.id = d.project_id WHERE d.project_id IN ($in) AND d.status <> 'accepted' AND d.due_date < ? ORDER BY d.due_date", [DB::today()]) : [];
        $pending = DB::all("SELECT a.*, (SELECT MIN(due_at) FROM approval_actions x WHERE x.approval_id = a.id AND x.status = 'pending') due FROM approvals a WHERE a.status = 'pending' ORDER BY a.submitted_at");
        $reportsMonth = $ids ? (int) DB::val("SELECT COUNT(DISTINCT project_id) FROM reports WHERE report_type = 'project' AND project_id IN ($in) AND period_start >= ?", [date('Y-m-01')]) : 0;
        $byStatus = []; foreach ($projects as $p) $byStatus[$p['status']] = ($byStatus[$p['status']] ?? 0) + 1;
        $pmCompliance = [];
        foreach ($active as $p) { $m = (int) $p['manager_id']; $pmCompliance[$m]['n'] = ($pmCompliance[$m]['n'] ?? 0) + 1; $pmCompliance[$m]['fresh'] = ($pmCompliance[$m]['fresh'] ?? 0) + ($p['last_update_at'] && strtotime($p['last_update_at']) >= strtotime("-$stale days") ? 1 : 0); }
        $agg = Progress::aggregate($active);
        $this->render('dashboard/pmo', compact('projects', 'active', 'quality', 'dqScore', 'lateMs', 'lateD', 'pending', 'reportsMonth', 'byStatus', 'pmCompliance', 'agg', 'from', 'to') + ['title' => _t('لوحة مكتب إدارة المشاريع', 'PMO dashboard')]);
    }

    public function unit(): void
    {
        require_perm('dashboard.unit');
        $unitId = reqi('unit_id') ?: (int) (DB::val("SELECT scope_id FROM user_roles WHERE user_id = ? AND scope_type = 'unit' LIMIT 1", [uid()]) ?: user()['unit_id']);
        $_GET['unit_id'] = $unitId;
        [$projects, $from, $to] = $this->filters();
        $ids = array_column($projects, 'id'); $in = DB::in($ids);
        $active = array_filter($projects, fn($p) => !in_array($p['status'], ['closed', 'completed'], true));
        $agg = Progress::aggregate($active);
        $subtree = Cache::unitSubtree((int) $unitId);
        $team = $ids ? DB::all("SELECT t.assignee_id, COUNT(*) n, SUM(CASE WHEN t.status = 'done' THEN 1 ELSE 0 END) done, SUM(CASE WHEN t.status <> 'done' AND t.end_date < ? THEN 1 ELSE 0 END) late, SUM(CASE WHEN t.status = 'done' AND t.actual_end BETWEEN ? AND ? THEN 1 ELSE 0 END) done_period FROM tasks t JOIN users u ON u.id = t.assignee_id WHERE t.project_id IN ($in) AND u.unit_id IN (" . DB::in($subtree) . ") GROUP BY t.assignee_id ORDER BY n DESC", [DB::today(), $from, $to]) : [];
        $risks = $ids ? DB::all("SELECT r.*, p.name_ar pname FROM risks r JOIN projects p ON p.id = r.project_id WHERE r.project_id IN ($in) AND r.status IN ('open','mitigating') ORDER BY r.score DESC LIMIT 10") : [];
        $issues = $ids ? DB::all("SELECT i.*, p.name_ar pname FROM issues i JOIN projects p ON p.id = i.project_id WHERE i.project_id IN ($in) AND i.status <> 'resolved' ORDER BY i.id DESC LIMIT 10") : [];
        $this->render('dashboard/unit', compact('projects', 'active', 'agg', 'team', 'risks', 'issues', 'unitId', 'from', 'to') + ['title' => _t('لوحة القطاع / الإدارة', 'Unit dashboard')]);
    }

    public function governance(): void
    {
        require_perm('dashboard.governance');
        [$projects, $from, $to] = $this->filters();
        $byType = DB::all("SELECT entity_type, status, COUNT(*) n FROM approvals WHERE submitted_at >= ? GROUP BY entity_type, status", [$from . ' 00:00:00']);
        $cycle = [];
        foreach (DB::all("SELECT entity_type, submitted_at, closed_at FROM approvals WHERE closed_at IS NOT NULL AND submitted_at >= ?", [date('Y-m-d', strtotime('-180 days'))]) as $a) {
            $cycle[$a['entity_type']][] = (strtotime($a['closed_at']) - strtotime($a['submitted_at'])) / 86400;
        }
        $overdue = (int) DB::val("SELECT COUNT(*) FROM approval_actions WHERE status = 'pending' AND due_at < ?", [DB::now()]);
        $escalated = (int) DB::val('SELECT COUNT(*) FROM approval_actions WHERE escalated = 1 AND acted_at IS NULL');
        $changes = DB::all('SELECT status, COUNT(*) n FROM change_requests GROUP BY status');
        $ids = array_column($projects, 'id'); $in = DB::in($ids);
        $heat = [];
        foreach ($ids ? DB::all("SELECT probability, impact, COUNT(*) n FROM risks WHERE project_id IN ($in) AND status IN ('open','mitigating') GROUP BY probability, impact") : [] as $r) $heat[$r['probability']][$r['impact']] = (int) $r['n'];
        $compliance = Compliance::evaluate();
        $audit = DB::all("SELECT substr(created_at,1,10) d, COUNT(*) n FROM audit_log WHERE created_at >= ? GROUP BY substr(created_at,1,10) ORDER BY d", [date('Y-m-d', strtotime('-30 days'))]);
        $permChanges = DB::all("SELECT * FROM audit_log WHERE action LIKE 'perm.%' OR action LIKE 'member.%' OR action LIKE 'role.%' ORDER BY id DESC LIMIT 10");
        $charters = ['approved' => 0, 'other' => 0]; $plans = ['approved' => 0, 'other' => 0];
        foreach ($projects as $p) {
            if (in_array($p['status'], ['cancelled'], true)) continue;
            $charters[DB::val('SELECT status FROM project_charters WHERE project_id = ?', [$p['id']]) === 'approved' ? 'approved' : 'other']++;
            $plans[$p['plan_status'] === 'approved' ? 'approved' : 'other']++;
        }
        $this->render('dashboard/governance', compact('projects', 'byType', 'cycle', 'overdue', 'escalated', 'changes', 'heat', 'compliance', 'audit', 'permChanges', 'charters', 'plans', 'from', 'to') + ['title' => _t('لوحة الحوكمة والرقابة', 'Governance dashboard')]);
    }
}
