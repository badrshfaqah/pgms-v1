<?php
class Integration
{
    public static function log(?int $intId, string $dir, string $op, int $records, string $status, string $msg = '', $payload = null): void
    {
        $isTest = 1;
        if ($intId) { $i = DB::row('SELECT mode FROM integrations WHERE id = ?', [$intId]); $isTest = ($i && $i['mode'] === 'live') ? 0 : 1; }
        $pl = $payload === null ? null : (is_string($payload) ? $payload : json_encode($payload, JSON_UNESCAPED_UNICODE));
        DB::insert('integration_logs', ['integration_id' => $intId, 'direction' => $dir, 'operation' => $op, 'records' => $records, 'status' => $status, 'message' => mb_substr($msg, 0, 2000), 'payload' => $pl ? mb_substr($pl, 0, 4000) : null, 'is_test' => $isTest, 'created_at' => DB::now()]);
        if ($intId) {
            $upd = ['last_sync_at' => DB::now(), 'last_status' => $status];
            if ($status === 'failed') $upd['status'] = 'error';
            elseif ($status === 'success') $upd['status'] = 'active';
            DB::update('integrations', $upd, 'id = ?', [$intId]);
        }
    }

    private static function headers(array $i): array
    {
        $h = ['Content-Type: application/json', 'Accept: application/json'];
        $cred = json_decode(Crypto::dec($i['credentials']), true) ?: [];
        switch ($i['auth_type']) {
            case 'bearer': if (!empty($cred['token'])) $h[] = 'Authorization: Bearer ' . $cred['token']; break;
            case 'basic': if (!empty($cred['username'])) $h[] = 'Authorization: Basic ' . base64_encode($cred['username'] . ':' . ($cred['password'] ?? '')); break;
            case 'apikey': if (!empty($cred['token'])) $h[] = ($cred['header'] ?? 'X-API-Key') . ': ' . $cred['token']; break;
        }
        return $h;
    }

    /** Outbound HTTP call. Returns [ok, httpCode, body] */
    public static function call(array $i, string $method = 'GET', $body = null, string $path = ''): array
    {
        if (!$i['endpoint_url'] || !function_exists('curl_init')) return [false, 0, 'No endpoint / cURL unavailable'];
        $url = rtrim($i['endpoint_url'], '/') . ($path ? '/' . ltrim($path, '/') : '');
        if (!preg_match('#^https?://#i', $url)) return [false, 0, 'Invalid URL'];
        $ch = curl_init($url);
        curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_CUSTOMREQUEST => $method, CURLOPT_HTTPHEADER => self::headers($i), CURLOPT_FOLLOWLOCATION => false]);
        if ($body !== null) curl_setopt($ch, CURLOPT_POSTFIELDS, is_string($body) ? $body : json_encode($body, JSON_UNESCAPED_UNICODE));
        $res = curl_exec($ch);
        $code = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
        $err = curl_error($ch);
        curl_close($ch);
        return [$res !== false && $code >= 200 && $code < 300, $code, $res === false ? $err : (string) $res];
    }

    public static function test(array $i): array
    {
        [$ok, $code, $body] = self::call($i, 'GET');
        self::log((int) $i['id'], 'out', 'connection_test', 0, $ok ? 'success' : 'failed', "HTTP $code " . mb_substr($body, 0, 300));
        return [$ok, $code, $body];
    }

    /** Standard outbound payload: project status feed */
    public static function projectFeed(?array $ids = null): array
    {
        $q = 'SELECT * FROM projects WHERE is_demo = 0' . ($ids ? ' AND id IN (' . DB::in($ids) . ')' : '');
        return array_map(fn($p) => [
            'code' => $p['code'], 'name' => $p['name_ar'], 'name_en' => $p['name_en'], 'status' => $p['status'], 'health' => $p['health'],
            'start_date' => $p['start_date'], 'end_date' => $p['end_date'], 'forecast_end' => $p['forecast_end'],
            'progress' => ['planned' => (float) $p['progress_planned'], 'actual' => (float) $p['progress_actual'], 'approved' => (float) $p['progress_approved']],
            'budget' => ['approved' => (float) $p['budget_approved']],
            'objectives' => DB::col('SELECT o.external_ref FROM project_objectives po JOIN strategic_objectives o ON o.id = po.objective_id WHERE po.project_id = ? AND o.external_ref IS NOT NULL', [$p['id']]),
        ], DB::all($q));
    }

    public static function push(array $i): array
    {
        $feed = self::projectFeed();
        [$ok, $code, $body] = self::call($i, 'POST', ['source' => 'PGMS', 'generated_at' => date('c'), 'projects' => $feed]);
        self::log((int) $i['id'], 'out', 'push_projects', count($feed), $ok ? 'success' : 'failed', "HTTP $code " . mb_substr($body, 0, 300));
        return [$ok, $code, $body];
    }
}

class Scheduler
{
    /** Daily jobs; safe to run repeatedly (dedupe keys) */
    public static function run(): array
    {
        $stats = ['projects' => 0, 'notifications' => 0, 'escalations' => 0];
        $today = DB::today();
        $before = (int) DB::val('SELECT COUNT(*) FROM notifications');
        foreach (DB::all("SELECT * FROM projects WHERE status NOT IN ('closed','cancelled')") as $p) {
            Progress::recalcProject((int) $p['id']);
            $stats['projects']++;
        }
        Progress::rollups();
        $pmo = Workflow::resolve(['approver_type' => 'role', 'approver_ref' => 'pmo_manager'], []);

        // tasks overdue / due soon
        foreach (DB::all("SELECT t.*, p.name_ar pname FROM tasks t JOIN projects p ON p.id = t.project_id WHERE t.status <> 'done' AND t.assignee_id IS NOT NULL AND t.end_date IS NOT NULL AND t.end_date <= ? AND p.status NOT IN ('closed','cancelled')", [date('Y-m-d', strtotime('+3 days'))]) as $t) {
            $late = $t['end_date'] < $today;
            Notifier::send((int) $t['assignee_id'], $late ? 'task_overdue' : 'task_due', ($late ? _t('مهمة متأخرة: ', 'Overdue task: ') : _t('موعد مهمة قريب: ', 'Task due soon: ')) . $t['name'], $t['pname'] . ' – ' . $t['end_date'], url('tasks/view', ['id' => $t['id']]), 'task:' . $t['id']);
        }
        // milestones & deliverables delayed
        foreach (DB::all("SELECT m.*, p.manager_id, p.name_ar pname FROM milestones m JOIN projects p ON p.id = m.project_id WHERE m.status = 'delayed' AND p.status NOT IN ('closed','cancelled')") as $m) {
            Notifier::send((int) $m['manager_id'], 'milestone_delayed', _t('معلم متأخر: ', 'Delayed milestone: ') . $m['name'], $m['pname'], url('projects/milestones', ['id' => $m['project_id']]), 'ms:' . $m['id']);
        }
        foreach (DB::all("SELECT d.*, p.manager_id, p.name_ar pname FROM deliverables d JOIN projects p ON p.id = d.project_id WHERE d.status NOT IN ('accepted') AND d.due_date < ? AND p.status NOT IN ('closed','cancelled')", [$today]) as $d) {
            foreach (array_unique(array_filter([(int) $d['manager_id'], (int) $d['owner_id']])) as $u) Notifier::send($u, 'deliverable_delayed', _t('مخرج متأخر: ', 'Delayed deliverable: ') . $d['name'], $d['pname'], url('deliverables/view', ['id' => $d['id']]), 'dlv:' . $d['id']);
        }
        // stale projects
        $staleDays = (int) Settings::get('stale_days', 14);
        foreach (DB::all("SELECT * FROM projects WHERE status IN ('planning','active') AND (last_update_at IS NULL OR last_update_at < ?)", [date('Y-m-d H:i:s', strtotime("-$staleDays days"))]) as $p) {
            Notifier::send((int) $p['manager_id'], 'stale', _t('لم يُحدَّث المشروع منذ مدة: ', 'Project not updated: ') . $p['name_ar'], '', url('projects/view', ['id' => $p['id']]), 'stale:' . $p['id']);
            if ($p['last_update_at'] && strtotime($p['last_update_at']) < strtotime('-' . ($staleDays * 2) . ' days')) {
                foreach ($pmo as $u) Notifier::send($u, 'stale', _t('تصعيد: مشروع غير محدَّث - ', 'Escalation: stale project – ') . $p['name_ar'], '', url('projects/view', ['id' => $p['id']]), 'stale-esc:' . $p['id']);
            }
        }
        // budget overrun
        foreach (DB::all("SELECT p.*, (SELECT COALESCE(SUM(amount),0) FROM costs c WHERE c.project_id = p.id AND c.cost_type IN ('expense','payment')) AS ac FROM projects p WHERE p.budget_approved > 0 AND p.status NOT IN ('closed','cancelled')") as $p) {
            if ((float) $p['ac'] > (float) $p['budget_approved']) {
                foreach (array_unique(array_filter([(int) $p['manager_id'], (int) $p['sponsor_id']])) as $u) Notifier::send($u, 'budget', _t('تجاوز الميزانية: ', 'Budget overrun: ') . $p['name_ar'], fmt_money($p['ac']) . ' / ' . fmt_money($p['budget_approved']), url('projects/finance', ['id' => $p['id']]), 'budget:' . $p['id']);
            }
        }
        // critical risks
        foreach (DB::all("SELECT r.*, p.manager_id FROM risks r JOIN projects p ON p.id = r.project_id WHERE r.status = 'open' AND r.score >= 15") as $r) {
            Notifier::send((int) $r['manager_id'], 'risk', _t('خطر حرج مفتوح: ', 'Critical risk open: ') . $r['title'], '', url('crud/index', ['e' => 'risks', 'project_id' => $r['project_id']]), 'risk:' . $r['id']);
        }
        // monthly report reminder from day 25
        if ((int) date('j') >= (int) Settings::get('report_reminder_day', 25)) {
            [$from] = Reports::period('monthly');
            foreach (DB::all("SELECT * FROM projects WHERE status IN ('active','planning') AND is_demo = 0") as $p) {
                if (!DB::val("SELECT COUNT(*) FROM reports WHERE project_id = ? AND report_type = 'project' AND period_start >= ?", [$p['id'], $from])) {
                    Notifier::send((int) $p['manager_id'], 'report_due', _t('موعد إصدار التقرير الشهري: ', 'Monthly report due: ') . $p['name_ar'], '', url('reports/create', ['project_id' => $p['id']]), 'rep:' . $p['id'] . ':' . $from);
                }
            }
        }
        $stats['escalations'] = Workflow::escalate();
        $stats['notifications'] = (int) DB::val('SELECT COUNT(*) FROM notifications') - $before;
        Settings::set('cron_last_full_run', DB::now());
        return $stats;
    }
}
