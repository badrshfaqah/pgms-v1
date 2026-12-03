<?php
class Lifecycle
{
    public static function phases(array $p): array
    {
        $tid = $p['template_id'] ?: DB::val('SELECT id FROM lifecycle_templates WHERE is_default = 1 ORDER BY id LIMIT 1');
        return $tid ? DB::all('SELECT * FROM lifecycle_phases WHERE template_id = ? ORDER BY sort, id', [$tid]) : [];
    }

    public static function gateMet(string $rule, int $pid): bool
    {
        switch ($rule) {
            case 'charter_approved':
                return (bool) DB::val("SELECT COUNT(*) FROM project_charters WHERE project_id = ? AND status = 'approved'", [$pid]);
            case 'plan_approved':
                return DB::val('SELECT plan_status FROM projects WHERE id = ?', [$pid]) === 'approved';
            case 'deliverables_accepted':
                $t = (int) DB::val('SELECT COUNT(*) FROM deliverables WHERE project_id = ?', [$pid]);
                $a = (int) DB::val("SELECT COUNT(*) FROM deliverables WHERE project_id = ? AND status = 'accepted'", [$pid]);
                return $t > 0 && $t === $a;
            case 'closure_approved':
                return DB::val('SELECT status FROM projects WHERE id = ?', [$pid]) === 'closed';
        }
        return true;
    }

    /** Next phase after current one */
    public static function next(array $p): ?array
    {
        $ph = self::phases($p);
        if (!$p['phase_id']) return $ph[0] ?? null;
        foreach ($ph as $i => $x) { if ((int) $x['id'] === (int) $p['phase_id']) return $ph[$i + 1] ?? null; }
        return null;
    }

    public static function advance(int $pid, bool $force = false): bool
    {
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
        $n = $p ? self::next($p) : null;
        if (!$n) return false;
        if (!$force && !self::gateMet($n['gate_rule'], $pid)) return false;
        DB::update('projects', ['phase_id' => $n['id']], 'id = ?', [$pid]);
        Audit::log('phase.advance', 'project', $pid, ['phase' => $n['name_ar'], 'forced' => $force]);
        return true;
    }

    /** Move forward automatically through phases whose entry gate (non-trivial) is now satisfied */
    public static function autoAdvance(int $pid): void
    {
        for ($i = 0; $i < 12; $i++) {
            $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
            $n = self::next($p);
            if (!$n || $n['gate_rule'] === 'none' || !self::gateMet($n['gate_rule'], $pid)) return;
            self::advance($pid);
        }
    }
}

class Baseline
{
    public static function create(int $pid, string $name = ''): int
    {
        $p = DB::row('SELECT * FROM projects WHERE id = ?', [$pid]);
        $data = [
            'project' => ['start_date' => $p['start_date'], 'end_date' => $p['end_date'], 'budget' => $p['budget_approved']],
            'milestones' => DB::all('SELECT id, name, weight, start_date, planned_date FROM milestones WHERE project_id = ?', [$pid]),
            'deliverables' => DB::all('SELECT id, name, milestone_id, weight, start_date, due_date FROM deliverables WHERE project_id = ?', [$pid]),
            'tasks' => DB::all('SELECT id, name, parent_id, weight, start_date, end_date FROM tasks WHERE project_id = ?', [$pid]),
        ];
        $v = (int) DB::val('SELECT MAX(version) FROM baselines WHERE project_id = ?', [$pid]) + 1;
        DB::update('baselines', ['is_current' => 0], 'project_id = ?', [$pid]);
        $id = DB::insert('baselines', ['project_id' => $pid, 'version' => $v, 'name' => $name ?: ('Baseline v' . $v), 'data' => json_encode($data, JSON_UNESCAPED_UNICODE), 'is_current' => 1, 'created_by' => uid() ?: null, 'created_at' => DB::now()]);
        Audit::log('baseline.create', 'project', $pid, ['version' => $v]);
        return $id;
    }

    public static function current(int $pid): ?array
    {
        $b = DB::row('SELECT * FROM baselines WHERE project_id = ? AND is_current = 1 ORDER BY id DESC LIMIT 1', [$pid]);
        if ($b) $b['data'] = json_decode($b['data'], true) ?: [];
        return $b;
    }

    /** index baseline items by type+id */
    public static function index(?array $b): array
    {
        $o = ['task' => [], 'milestone' => [], 'deliverable' => []];
        if (!$b) return $o;
        foreach ($b['data']['tasks'] ?? [] as $t) $o['task'][$t['id']] = ['start' => $t['start_date'], 'end' => $t['end_date']];
        foreach ($b['data']['milestones'] ?? [] as $t) $o['milestone'][$t['id']] = ['start' => $t['start_date'], 'end' => $t['planned_date']];
        foreach ($b['data']['deliverables'] ?? [] as $t) $o['deliverable'][$t['id']] = ['start' => $t['start_date'], 'end' => $t['due_date']];
        return $o;
    }
}
