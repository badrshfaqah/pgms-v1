<?php
class IntegrationsController extends Controller
{
    public function index(): void
    {
        require_perm('integrations.manage');
        $ints = DB::all('SELECT i.*, (SELECT COUNT(*) FROM integration_logs l WHERE l.integration_id = i.id) logs, (SELECT COUNT(*) FROM integration_logs l WHERE l.integration_id = i.id AND l.is_test = 0 AND l.status = \'success\' AND l.created_at >= ?) live_ok FROM integrations i ORDER BY i.system_type, i.id', [date('Y-m-d H:i:s', strtotime('-90 days'))]);
        $tokens = DB::all('SELECT * FROM api_tokens ORDER BY id DESC');
        $logs = DB::all('SELECT l.*, i.name iname FROM integration_logs l LEFT JOIN integrations i ON i.id = l.integration_id ORDER BY l.id DESC LIMIT 30');
        $newToken = $_SESSION['new_token'] ?? null; unset($_SESSION['new_token']);
        $this->render('integrations/index', compact('ints', 'tokens', 'logs', 'newToken') + ['title' => _t('مركز التكامل', 'Integration center')]);
    }

    public function form(): void
    {
        require_perm('integrations.manage');
        $i = reqi('id') ? DB::row('SELECT * FROM integrations WHERE id = ?', [reqi('id')]) : ['id' => 0, 'system_type' => 'other', 'direction' => 'both', 'mode' => 'test', 'status' => 'not_configured', 'auth_type' => 'bearer'];
        $cred = json_decode(Crypto::dec($i['credentials'] ?? ''), true) ?: [];
        $this->render('integrations/form', ['i' => $i, 'cred' => $cred, 'title' => _t('إعداد تكامل', 'Integration setup')]);
    }

    public function save(): void
    {
        require_perm('integrations.manage');
        $id = reqi('id');
        $old = $id ? DB::row('SELECT * FROM integrations WHERE id = ?', [$id]) : null;
        $d = $this->fields(['name', 'system_type', 'direction', 'mode', 'status', 'endpoint_url', 'auth_type', 'mapping', 'notes']);
        if (!$d['name'] || !in_array($d['system_type'], Lang::enumKeys('system_type'), true)) { flash('error', _t('الاسم ونوع النظام مطلوبان', 'Name and system type required')); back(); }
        if ($d['endpoint_url'] && !preg_match('#^https?://#i', $d['endpoint_url'])) { flash('error', _t('عنوان غير صالح', 'Invalid URL')); back(); }
        if ($d['mapping'] && json_decode($d['mapping']) === null) { flash('error', _t('خريطة الحقول يجب أن تكون JSON صالحًا', 'Mapping must be valid JSON')); back(); }
        foreach (['direction' => 'direction', 'mode' => 'int_mode', 'status' => 'int_status'] as $k => $g) if (!in_array($d[$k], Lang::enumKeys($g), true)) $d[$k] = Lang::enumKeys($g)[0];
        if (!in_array($d['auth_type'], ['none', 'bearer', 'basic', 'apikey'], true)) $d['auth_type'] = 'none';
        $oldCred = json_decode(Crypto::dec($old['credentials'] ?? ''), true) ?: [];
        $cred = ['token' => (string) post('cred_token') !== '' ? (string) post('cred_token') : ($oldCred['token'] ?? ''), 'username' => (string) post('cred_username'), 'password' => (string) post('cred_password') !== '' ? (string) post('cred_password') : ($oldCred['password'] ?? ''), 'header' => (string) post('cred_header') ?: 'X-API-Key'];
        $d['credentials'] = Crypto::enc(json_encode($cred));
        if ($old && $old['mode'] !== $d['mode']) Audit::log('integration.mode', 'integration', $id, ['from' => $old['mode'], 'to' => $d['mode']]);
        if ($old) DB::update('integrations', $d, 'id = ?', [$id]); else $id = DB::insert('integrations', $d + ['created_at' => DB::now()]);
        Audit::log($old ? 'integration.update' : 'integration.create', 'integration', $id, array_diff_key($d, ['credentials' => 1]));
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('integrations/view', ['id' => $id]);
    }

    public function view(): void
    {
        require_perm('integrations.manage');
        $i = DB::row('SELECT * FROM integrations WHERE id = ?', [reqi('id')]);
        if (!$i) redirect('integrations/index');
        $logs = DB::all('SELECT * FROM integration_logs WHERE integration_id = ? ORDER BY id DESC LIMIT 200', [$i['id']]);
        $tokens = DB::all('SELECT * FROM api_tokens WHERE integration_id = ?', [$i['id']]);
        $this->render('integrations/view', ['i' => $i, 'logs' => $logs, 'tokens' => $tokens, 'title' => $i['name']]);
    }

    public function test(): void
    {
        require_perm('integrations.manage');
        $i = DB::row('SELECT * FROM integrations WHERE id = ?', [reqi('id')]);
        [$ok, $code, $body] = Integration::test($i);
        flash($ok ? 'success' : 'error', ($ok ? _t('نجح الاتصال', 'Connection OK') : _t('فشل الاتصال', 'Connection failed')) . " (HTTP $code) " . mb_substr(strip_tags($body), 0, 200));
        redirect('integrations/view', ['id' => $i['id']]);
    }

    public function push(): void
    {
        require_perm('integrations.manage');
        $i = DB::row('SELECT * FROM integrations WHERE id = ?', [reqi('id')]);
        [$ok, $code] = Integration::push($i);
        flash($ok ? 'success' : 'error', ($ok ? _t('تم إرسال بيانات المشاريع', 'Project feed sent') : _t('فشل الإرسال', 'Push failed')) . " (HTTP $code)");
        redirect('integrations/view', ['id' => $i['id']]);
    }

    public function token(): void
    {
        require_perm('integrations.manage');
        if (post('revoke')) {
            DB::update('api_tokens', ['is_active' => 0], 'id = ?', [(int) post('revoke')]);
            Audit::log('token.revoke', 'api_token', (int) post('revoke'));
            redirect('integrations/index');
        }
        $name = trim((string) post('name'));
        $scopes = array_intersect((array) ($_POST['scopes'] ?? []), ['read', 'strategy', 'finance', 'procurement', 'hr', 'audit']);
        if (!$name || !$scopes) { flash('error', _t('الاسم والنطاقات مطلوبة', 'Name and scopes required')); back(); }
        $raw = 'pgms_' . bin2hex(random_bytes(24));
        $id = DB::insert('api_tokens', ['name' => $name, 'integration_id' => (int) post('integration_id') ?: null, 'token_hash' => hash('sha256', $raw), 'token_prefix' => substr($raw, 0, 10), 'scopes' => implode(',', $scopes), 'is_active' => 1, 'created_at' => DB::now()]);
        Audit::log('token.create', 'api_token', $id, ['scopes' => $scopes]);
        $_SESSION['new_token'] = $raw;
        redirect('integrations/index');
    }

    public function docs(): void
    {
        require_perm('integrations.manage');
        $this->render('integrations/docs', ['title' => _t('توثيق واجهات API', 'API documentation')]);
    }

    /** Printable evidence page for DGA requirement 2 */
    public function evidence(): void
    {
        require_perm('compliance.view');
        $ints = DB::all('SELECT * FROM integrations ORDER BY system_type, id');
        $stats = [];
        foreach ($ints as $i) $stats[$i['id']] = DB::row("SELECT COUNT(*) n, SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) ok, SUM(records) recs, MAX(created_at) last FROM integration_logs WHERE integration_id = ? AND is_test = 0 AND created_at >= ?", [$i['id'], date('Y-m-d', strtotime('-90 days'))]);
        View::render('integrations/evidence', ['ints' => $ints, 'stats' => $stats, 'title' => _t('عمليات الربط والتكامل', 'Integration operations')], req('print') ? 'print' : 'main');
    }
}
