<?php
/**
 * REST API v1 – JSON. Auth: "Authorization: Bearer <token>" (tokens created in the Integration Center).
 * URL form (works without URL rewriting): index.php?r=api/v1/<resource>
 */
class ApiController
{
    private ?array $token = null;

    private function fail(int $code, string $msg): void { json_out(['ok' => false, 'error' => $msg], $code); }

    private function auth(): void
    {
        $h = $_SERVER['HTTP_AUTHORIZATION'] ?? ($_SERVER['REDIRECT_HTTP_AUTHORIZATION'] ?? '');
        if (!$h && function_exists('getallheaders')) { foreach (getallheaders() as $k => $v) if (strtolower($k) === 'authorization') $h = $v; }
        if (!$h && !empty($_SERVER['HTTP_X_API_KEY'])) $h = 'Bearer ' . $_SERVER['HTTP_X_API_KEY'];
        if (!preg_match('/^Bearer\s+(\S+)$/i', (string) $h, $m)) $this->fail(401, 'Missing bearer token');
        $t = DB::row('SELECT * FROM api_tokens WHERE token_hash = ? AND is_active = 1', [hash('sha256', $m[1])]);
        if (!$t) $this->fail(401, 'Invalid token');
        DB::update('api_tokens', ['last_used_at' => DB::now()], 'id = ?', [$t['id']]);
        $this->token = $t;
    }

    private function scope(string $s): void
    {
        $sc = array_map('trim', explode(',', (string) $this->token['scopes']));
        if (!in_array('*', $sc, true) && !in_array($s, $sc, true)) $this->fail(403, "Scope '$s' required");
    }

    private function body(): array
    {
        $raw = file_get_contents('php://input');
        $d = json_decode((string) $raw, true);
        if (!is_array($d)) $this->fail(400, 'Invalid JSON body');
        return isset($d['items']) && is_array($d['items']) ? $d['items'] : (($d && array_keys($d) === range(0, count($d) - 1)) ? $d : [$d]);
    }

    private function log(string $op, int $n, string $status, string $msg = '', $payload = null): void
    {
        Integration::log($this->token['integration_id'] ? (int) $this->token['integration_id'] : null, 'in', $op, $n, $status, $msg, $payload);
    }

    public function dispatch(string $path): void
    {
        header('Access-Control-Allow-Origin: ' . (Settings::get('api_cors_origin') ?: 'null'));
        $this->auth();
        $method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
        $seg = array_values(array_filter(explode('/', trim($path, '/'))));
        if (($seg[0] ?? '') !== 'v1') $this->fail(404, 'Unknown API version');
        $res = $seg[1] ?? '';
        try {
            switch (true) {
                case $res === 'ping': json_out(['ok' => true, 'system' => 'PGMS', 'version' => PGMS_VERSION, 'time' => date('c')]);
                case $res === 'projects' && $method === 'GET' && !isset($seg[2]):
                    $this->scope('read'); $feed = Integration::projectFeed(); $this->log('GET projects', count($feed), 'success'); json_out(['ok' => true, 'data' => $feed]);
                case $res === 'projects' && $method === 'GET' && isset($seg[2]):
                    $this->scope('read');
                    $p = DB::row('SELECT * FROM projects WHERE code = ? AND is_demo = 0', [$seg[2]]);
                    if (!$p) $this->fail(404, 'Project not found');
                    if (($seg[3] ?? '') === 'milestones') {
                        $ms = array_map(fn($m) => ['name' => $m['name'], 'weight' => (float) $m['weight'], 'planned_date' => $m['planned_date'], 'status' => $m['status'], 'planned' => (float) $m['progress_planned'], 'actual' => (float) $m['progress_actual'], 'approved' => (float) $m['progress_approved'],
                            'deliverables' => array_map(fn($d) => ['name' => $d['name'], 'due_date' => $d['due_date'], 'status' => $d['status'], 'actual' => (float) $d['progress_actual']], DB::all('SELECT * FROM deliverables WHERE milestone_id = ?', [$m['id']]))], DB::all('SELECT * FROM milestones WHERE project_id = ? ORDER BY sort', [$p['id']]));
                        $this->log('GET milestones ' . $p['code'], count($ms), 'success'); json_out(['ok' => true, 'data' => $ms]);
                    }
                    $this->log('GET project ' . $p['code'], 1, 'success'); json_out(['ok' => true, 'data' => Integration::projectFeed([(int) $p['id']])[0] ?? null]);
                case $res === 'progress' && $method === 'GET':
                    $this->scope('read'); $a = Progress::aggregate(DB::all("SELECT * FROM projects WHERE is_demo = 0 AND status <> 'cancelled'")); $this->log('GET progress', 1, 'success'); json_out(['ok' => true, 'data' => $a]);
                case $res === 'strategy' && ($seg[2] ?? '') === 'objectives' && $method === 'POST':
                    $this->scope('strategy'); $n = 0;
                    foreach ($this->body() as $o) {
                        if (empty($o['external_ref']) || empty($o['name'])) continue;
                        $ex = DB::val('SELECT id FROM strategic_objectives WHERE external_ref = ?', [$o['external_ref']]);
                        $row = ['code' => $o['code'] ?? null, 'name_ar' => $o['name'], 'name_en' => $o['name_en'] ?? null, 'perspective' => $o['perspective'] ?? null, 'external_ref' => $o['external_ref'], 'is_active' => 1];
                        if ($ex) DB::update('strategic_objectives', $row, 'id = ?', [$ex]); else $ex = DB::insert('strategic_objectives', $row);
                        foreach ((array) ($o['kpis'] ?? []) as $k) {
                            if (empty($k['external_ref'])) continue;
                            $kid = DB::val('SELECT id FROM kpis WHERE external_ref = ?', [$k['external_ref']]);
                            $kr = ['objective_id' => $ex, 'name' => $k['name'] ?? $k['external_ref'], 'unit' => $k['unit'] ?? null, 'baseline' => $k['baseline'] ?? null, 'target' => $k['target'] ?? null, 'actual' => $k['actual'] ?? null, 'external_ref' => $k['external_ref'], 'updated_at' => DB::now()];
                            if ($kid) DB::update('kpis', $kr, 'id = ?', [$kid]); else DB::insert('kpis', $kr);
                        }
                        $n++;
                    }
                    $this->log('POST strategy/objectives', $n, 'success'); json_out(['ok' => true, 'upserted' => $n]);
                case $res === 'finance' && ($seg[2] ?? '') === 'costs' && $method === 'POST':
                    $this->scope('finance'); $n = 0; $skip = 0;
                    foreach ($this->body() as $c) {
                        $pid = DB::val('SELECT id FROM projects WHERE code = ?', [$c['project_code'] ?? '']);
                        $type = in_array($c['type'] ?? '', ['commitment', 'expense', 'payment'], true) ? $c['type'] : null;
                        if (!$pid || !$type || !is_numeric($c['amount'] ?? null)) { $skip++; continue; }
                        $row = ['project_id' => $pid, 'cost_type' => $type, 'amount' => (float) $c['amount'], 'cost_date' => $c['date'] ?? DB::today(), 'description' => mb_substr((string) ($c['description'] ?? ''), 0, 250), 'source' => 'integration', 'external_ref' => $c['external_ref'] ?? null];
                        $ex = !empty($c['external_ref']) ? DB::val('SELECT id FROM costs WHERE external_ref = ? AND source = ?', [$c['external_ref'], 'integration']) : null;
                        if ($ex) DB::update('costs', $row, 'id = ?', [$ex]); else DB::insert('costs', $row + ['created_at' => DB::now()]);
                        $n++;
                    }
                    $this->log('POST finance/costs', $n, $skip ? 'partial' : 'success', "skipped=$skip"); json_out(['ok' => true, 'upserted' => $n, 'skipped' => $skip]);
                case $res === 'procurement' && ($seg[2] ?? '') === 'contracts' && $method === 'POST':
                    $this->scope('procurement'); $n = 0; $skip = 0;
                    foreach ($this->body() as $c) {
                        $pid = DB::val('SELECT id FROM projects WHERE code = ?', [$c['project_code'] ?? '']);
                        if (!$pid || empty($c['contract_no'])) { $skip++; continue; }
                        $row = ['project_id' => $pid, 'contract_no' => $c['contract_no'], 'vendor' => $c['vendor'] ?? null, 'title' => $c['title'] ?? $c['contract_no'], 'value' => (float) ($c['value'] ?? 0), 'start_date' => $c['start_date'] ?? null, 'end_date' => $c['end_date'] ?? null, 'status' => in_array($c['status'] ?? '', Lang::enumKeys('contract_status'), true) ? $c['status'] : 'active', 'external_ref' => $c['external_ref'] ?? $c['contract_no']];
                        $ex = DB::val('SELECT id FROM contracts WHERE project_id = ? AND contract_no = ?', [$pid, $c['contract_no']]);
                        if ($ex) DB::update('contracts', $row, 'id = ?', [$ex]); else DB::insert('contracts', $row);
                        $n++;
                    }
                    $this->log('POST procurement/contracts', $n, $skip ? 'partial' : 'success', "skipped=$skip"); json_out(['ok' => true, 'upserted' => $n, 'skipped' => $skip]);
                case $res === 'hr' && ($seg[2] ?? '') === 'employees' && $method === 'POST':
                    $this->scope('hr'); $n = 0; $skip = 0;
                    foreach ($this->body() as $e) {
                        if (empty($e['employee_no']) || empty($e['full_name_ar'])) { $skip++; continue; }
                        $unit = !empty($e['unit_code']) ? DB::val('SELECT id FROM org_units WHERE code = ?', [$e['unit_code']]) : null;
                        $row = ['employee_no' => $e['employee_no'], 'full_name_ar' => $e['full_name_ar'], 'full_name_en' => $e['full_name_en'] ?? null, 'email' => $e['email'] ?? null, 'job_title' => $e['job_title'] ?? null, 'unit_id' => $unit ?: null, 'is_active' => isset($e['is_active']) ? (int) (bool) $e['is_active'] : 1, 'updated_at' => DB::now()];
                        $ex = DB::val('SELECT id FROM users WHERE employee_no = ?', [$e['employee_no']]);
                        if ($ex) DB::update('users', $row, 'id = ?', [$ex]);
                        else {
                            $uname = preg_replace('/[^a-z0-9._-]/i', '', (string) ($e['username'] ?? ('emp' . $e['employee_no'])));
                            if (DB::val('SELECT COUNT(*) FROM users WHERE username = ?', [$uname])) $uname .= '.' . $e['employee_no'];
                            DB::insert('users', $row + ['username' => $uname, 'password_hash' => password_hash(bin2hex(random_bytes(12)), PASSWORD_DEFAULT), 'must_change_password' => 1, 'lang' => 'ar', 'created_at' => DB::now()]);
                        }
                        $n++;
                    }
                    foreach ($this->body() as $e) { if (!empty($e['manager_employee_no']) && !empty($e['employee_no'])) { $m = DB::val('SELECT id FROM users WHERE employee_no = ?', [$e['manager_employee_no']]); if ($m) DB::update('users', ['manager_id' => $m], 'employee_no = ?', [$e['employee_no']]); } }
                    $this->log('POST hr/employees', $n, $skip ? 'partial' : 'success', "skipped=$skip"); json_out(['ok' => true, 'upserted' => $n, 'skipped' => $skip]);
                case $res === 'audit' && ($seg[2] ?? '') === 'events' && $method === 'GET':
                    $this->scope('audit');
                    $since = preg_match('/^\d{4}-\d{2}-\d{2}/', (string) ($_GET['since'] ?? '')) ? $_GET['since'] : date('Y-m-d', strtotime('-7 days'));
                    $rows = DB::all('SELECT id, user_id, action, entity_type, entity_id, details, created_at FROM audit_log WHERE created_at >= ? ORDER BY id LIMIT 5000', [$since]);
                    $this->log('GET audit/events', count($rows), 'success'); json_out(['ok' => true, 'data' => $rows]);
                case $res === 'approvals' && $method === 'GET':
                    $this->scope('audit');
                    $rows = DB::all("SELECT a.id, a.entity_type, a.title, a.status, a.submitted_at, a.closed_at FROM approvals a WHERE a.submitted_at >= ? ORDER BY a.id", [date('Y-m-d', strtotime('-90 days'))]);
                    $this->log('GET approvals', count($rows), 'success'); json_out(['ok' => true, 'data' => $rows]);
            }
        } catch (Throwable $e) {
            $this->log("$method $path", 0, 'failed', $e->getMessage());
            $this->fail(500, 'Server error');
        }
        $this->fail(404, 'Unknown endpoint');
    }
}
