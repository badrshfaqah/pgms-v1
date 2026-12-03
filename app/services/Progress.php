<?php
/**
 * Unified progress engine.
 * Three measures per element: planned (time-phased), actual (execution), approved (formally accepted).
 * Double counting is prevented: with method "milestones", tasks contribute to the project ONLY through the
 * deliverable they are linked to; deliverables roll up to milestones; milestones roll up to the project.
 */
class Progress
{
    public static function timePct(?string $start, ?string $end, ?string $asOf = null): float
    {
        $asOf = $asOf ?: date('Y-m-d');
        if (!$end) return 0;
        $start = $start ?: $end;
        $s = strtotime($start); $e = strtotime($end); $t = strtotime($asOf);
        if ($t < $s) return 0;
        if ($t >= $e) return 100;
        return round(100 * (($t - $s) / 86400 + 1) / (($e - $s) / 86400 + 1), 2);
    }

    private static function wavg(array $items, string $field, string $wField = 'weight'): float
    {
        $sw = 0; $sv = 0;
        foreach ($items as $i) { $w = max(0, (float) ($i[$wField] ?? 1)); $sw += $w; $sv += $w * (float) $i[$field]; }
        return $sw > 0 ? round($sv / $sw, 2) : 0;
    }

    /** Recalculate everything for one project and store results + today's snapshots */
    public static function recalcProject(int $pid, ?string $asOf = null): array
    {
        $asOf = $asOf ?: DB::today();
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
        if (!$p) return [];

        // ---- tasks tree ----
        $tasks = DB::map('SELECT * FROM tasks WHERE project_id = ? ORDER BY sort, id', [$pid]);
        $children = [];
        foreach ($tasks as $t) { $children[(int) $t['parent_id']][] = (int) $t['id']; }
        $calc = [];
        $walk = function (int $id) use (&$walk, &$calc, $tasks, $children, $asOf) {
            $t = $tasks[$id];
            if (!empty($children[$id])) {
                $kids = [];
                foreach ($children[$id] as $c) { $kids[] = $walk($c) + ['weight' => $tasks[$c]['weight']]; }
                $r = ['actual' => self::wavg($kids, 'actual'), 'planned' => self::wavg($kids, 'planned')];
            } else {
                $r = ['actual' => $t['status'] === 'done' ? 100.0 : (float) $t['progress'], 'planned' => self::timePct($t['start_date'], $t['end_date'], $asOf)];
            }
            $calc[$id] = $r;
            return $r;
        };
        foreach ($children[0] ?? [] as $root) $walk($root);
        foreach ($calc as $id => $r) {
            if (!empty($children[$id]) && abs((float) $tasks[$id]['progress'] - $r['actual']) > 0.009) {
                DB::update('tasks', ['progress' => $r['actual']], 'id = ?', [$id]);
            }
        }

        // ---- deliverables ----
        $dlvs = DB::map('SELECT * FROM deliverables WHERE project_id = ? ORDER BY sort, id', [$pid]);
        $msMap = DB::map('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort, planned_date, id', [$pid]);
        foreach ($dlvs as $id => $d) {
            // top-most tasks linked to this deliverable (parent not linked to same deliverable)
            $linked = [];
            foreach ($tasks as $t) {
                if ((int) $t['deliverable_id'] !== $id) continue;
                $par = (int) $t['parent_id'];
                if ($par && isset($tasks[$par]) && (int) $tasks[$par]['deliverable_id'] === $id) continue;
                $linked[] = ['weight' => $t['weight']] + $calc[$t['id']];
            }
            $actual = $linked ? self::wavg($linked, 'actual') : (float) $d['progress_manual'];
            if ($d['status'] === 'accepted') $actual = 100.0;
            $start = $d['start_date'] ?: ($d['milestone_id'] && isset($msMap[$d['milestone_id']]) ? $msMap[$d['milestone_id']]['start_date'] : null) ?: $p['start_date'];
            $planned = self::timePct($start, $d['due_date'], $asOf);
            $dlvs[$id]['actual'] = $actual;
            $dlvs[$id]['planned'] = $planned;
            $dlvs[$id]['approved'] = $d['status'] === 'accepted' ? 100.0 : 0.0;
            $upd = ['progress_actual' => $actual, 'progress_planned' => $planned];
            if ($d['status'] === 'not_started' && $actual > 0) $upd['status'] = 'in_progress';
            DB::update('deliverables', $upd, 'id = ?', [$id]);
            self::snapshot('deliverable', $id, $planned, $actual, $dlvs[$id]['approved'], $asOf);
        }

        // ---- milestones ----
        $byMs = [];
        foreach ($dlvs as $d) { if ($d['milestone_id']) $byMs[(int) $d['milestone_id']][] = $d; }
        foreach ($msMap as $id => $m) {
            $ds = $byMs[$id] ?? [];
            if ($ds) {
                $actual = self::wavg($ds, 'actual'); $planned = self::wavg($ds, 'planned'); $approved = self::wavg($ds, 'approved');
                $allAccepted = count(array_filter($ds, fn($d) => $d['status'] === 'accepted')) === count($ds);
            } else {
                $done = $m['status'] === 'achieved';
                $actual = $done ? 100.0 : (float) $m['progress_actual'];
                $approved = $done ? 100.0 : 0.0;
                $planned = self::timePct($m['start_date'] ?: $p['start_date'], $m['planned_date'], $asOf);
                $allAccepted = $done;
            }
            $status = $allAccepted ? 'achieved' : (($m['planned_date'] && $m['planned_date'] < $asOf) ? 'delayed' : ($actual > 0 ? 'in_progress' : 'pending'));
            $upd = ['progress_actual' => $actual, 'progress_planned' => $planned, 'progress_approved' => $approved, 'status' => $status];
            if ($allAccepted && !$m['actual_date']) {
                $last = $ds ? max(array_map(fn($d) => substr((string) $d['accepted_at'], 0, 10), $ds)) : $asOf;
                $upd['actual_date'] = $last ?: $asOf;
            }
            DB::update('milestones', $upd, 'id = ?', [$id]);
            $msMap[$id] = array_merge($m, ['actual' => $actual, 'planned' => $planned, 'approved' => $approved]);
            self::snapshot('milestone', $id, $planned, $actual, $approved, $asOf);
        }

        // ---- project ----
        $method = $p['progress_method'] ?: 'milestones';
        if ($method === 'milestones' && $msMap) {
            $actual = self::wavg($msMap, 'actual'); $planned = self::wavg($msMap, 'planned'); $approved = self::wavg($msMap, 'approved');
            // deliverables not assigned to any milestone are reported but not counted (flagged in data-quality checks)
        } else {
            $tops = [];
            foreach ($children[0] ?? [] as $tid) { $tops[] = ['weight' => $tasks[$tid]['weight']] + $calc[$tid]; }
            $actual = $tops ? self::wavg($tops, 'actual') : 0;
            $planned = $tops ? self::wavg($tops, 'planned') : self::timePct($p['start_date'], $p['end_date'], $asOf);
            $approved = $msMap ? self::wavg($msMap, 'approved') : ($dlvs ? self::wavg($dlvs, 'approved') : 0);
        }
        if (!$msMap && !$tasks) { $planned = self::timePct($p['start_date'], $p['end_date'], $asOf); }

        $spi = $planned > 0 ? round($actual / $planned, 3) : null;
        $forecast = $p['end_date'];
        if ($actual >= 100) {
            $forecast = $p['actual_end'] ?: $asOf;
        } elseif ($p['start_date'] && $actual > 0 && $asOf > $p['start_date']) {
            $elapsed = max(1, days_between($p['start_date'], $asOf));
            $est = (int) ceil($elapsed * 100 / $actual);
            $forecast = date('Y-m-d', strtotime($p['start_date'] . " +$est days"));
            if ($p['end_date'] && $forecast < $p['end_date'] && $spi !== null && $spi >= 1) $forecast = $p['end_date'];
        } elseif ($p['end_date'] && $p['end_date'] < $asOf) {
            $forecast = $asOf;
        }

        $gap = $planned - $actual;
        $red = (float) Settings::get('health_red_gap', 15);
        $amber = (float) Settings::get('health_amber_gap', 5);
        $health = 'green';
        if ($gap > $red || ($p['end_date'] && $forecast && days_between($p['end_date'], $forecast) > 60)) $health = 'red';
        elseif ($gap > $amber || ($p['end_date'] && $forecast && days_between($p['end_date'], $forecast) > 14)) $health = 'amber';
        if (in_array($p['status'], ['completed', 'closed'], true)) $health = 'green';
        $critRisks = (int) DB::val("SELECT COUNT(*) FROM risks WHERE project_id = ? AND status IN ('open','mitigating') AND score >= 15", [$pid]);
        if ($critRisks && $health === 'green') $health = 'amber';

        DB::update('projects', [
            'progress_actual' => $actual, 'progress_planned' => $planned, 'progress_approved' => $approved,
            'spi' => $spi, 'forecast_end' => $forecast, 'health' => $health,
        ], 'id = ?', [$pid]);
        self::snapshot('project', $pid, $planned, $actual, $approved, $asOf);

        return compact('planned', 'actual', 'approved', 'spi', 'forecast', 'health');
    }

    public static function snapshot(string $type, int $id, float $planned, float $actual, float $approved, ?string $date = null): void
    {
        $date = $date ?: DB::today();
        DB::delete('progress_snapshots', 'entity_type = ? AND entity_id = ? AND snap_date = ?', [$type, $id, $date]);
        DB::insert('progress_snapshots', ['entity_type' => $type, 'entity_id' => $id, 'snap_date' => $date, 'planned' => $planned, 'actual' => $actual, 'approved' => $approved]);
    }

    /** Weighted aggregate of a list of project rows (by project weight, or by budget when configured) */
    public static function aggregate(array $projects): array
    {
        $byBudget = Settings::get('rollup_weight', 'weight') === 'budget';
        $items = [];
        foreach ($projects as $p) {
            $w = $byBudget ? max(1, (float) $p['budget_approved']) : max(0.0001, (float) $p['weight']);
            $items[] = ['weight' => $w, 'planned' => $p['progress_planned'], 'actual' => $p['progress_actual'], 'approved' => $p['progress_approved']];
        }
        return ['planned' => self::wavg($items, 'planned'), 'actual' => self::wavg($items, 'actual'), 'approved' => self::wavg($items, 'approved'), 'count' => count($items)];
    }

    /** Time series for charts */
    public static function series(string $type, int $id, int $days = 120): array
    {
        return DB::all('SELECT snap_date, planned, actual, approved FROM progress_snapshots WHERE entity_type = ? AND entity_id = ? AND snap_date >= ? ORDER BY snap_date', [$type, $id, date('Y-m-d', strtotime("-$days days"))]);
    }

    /** Progress achieved within a period = actual(end) - actual(start) */
    public static function periodGain(string $type, int $id, string $from, string $to): float
    {
        $a = DB::val('SELECT actual FROM progress_snapshots WHERE entity_type = ? AND entity_id = ? AND snap_date <= ? ORDER BY snap_date DESC LIMIT 1', [$type, $id, $from]);
        $b = DB::val('SELECT actual FROM progress_snapshots WHERE entity_type = ? AND entity_id = ? AND snap_date <= ? ORDER BY snap_date DESC LIMIT 1', [$type, $id, $to]);
        return round((float) $b - (float) $a, 2);
    }

    /** Recompute program & portfolio snapshots */
    public static function rollups(?string $asOf = null): void
    {
        foreach (DB::col('SELECT id FROM programs') as $id) {
            $a = self::aggregate(DB::all("SELECT * FROM projects WHERE program_id = ? AND status <> 'cancelled'", [$id]));
            self::snapshot('program', (int) $id, $a['planned'], $a['actual'], $a['approved'], $asOf);
        }
        foreach (DB::col('SELECT id FROM portfolios') as $id) {
            $a = self::aggregate(DB::all("SELECT p.* FROM projects p LEFT JOIN programs pr ON pr.id = p.program_id WHERE (p.portfolio_id = ? OR pr.portfolio_id = ?) AND p.status <> 'cancelled'", [$id, $id]));
            self::snapshot('portfolio', (int) $id, $a['planned'], $a['actual'], $a['approved'], $asOf);
        }
        $a = self::aggregate(DB::all("SELECT * FROM projects WHERE status <> 'cancelled' AND is_demo = 0"));
        self::snapshot('org', 0, $a['planned'], $a['actual'], $a['approved'], $asOf);
    }

    public static function touch(int $pid): void
    {
        DB::update('projects', ['last_update_at' => DB::now(), 'updated_at' => DB::now()], 'id = ?', [$pid]);
        self::recalcProject($pid);
    }
}
