<?php
class ComplianceController extends Controller
{
    public function index(): void
    {
        require_perm('compliance.view');
        $res = Compliance::evaluate();
        $this->render('compliance/index', ['res' => $res, 'overall' => Compliance::overall($res), 'title' => _t('مركز الامتثال – معيار 5.11.2', 'Compliance center – 5.11.2')]);
    }

    public function requirement(): void
    {
        require_perm('compliance.view');
        $req = DB::row('SELECT * FROM compliance_requirements WHERE id = ?', [reqi('id')]);
        if (!$req) redirect('compliance/index');
        $res = Compliance::evaluate()[$req['code']];
        $ev = DB::all('SELECT * FROM compliance_evidence WHERE requirement_id = ? ORDER BY id DESC', [$req['id']]);
        $reports = DB::all("SELECT id, title, status, generated_at, is_demo FROM reports WHERE report_type IN ('project','milestones') ORDER BY id DESC LIMIT 40");
        $this->render('compliance/requirement', ['req' => $req, 'res' => $res, 'ev' => $ev, 'reports' => $reports, 'title' => $req['code']]);
    }

    public function update(): void
    {
        require_perm('compliance.manage');
        $req = DB::row('SELECT * FROM compliance_requirements WHERE id = ?', [reqi('id')]);
        $st = in_array(post('status'), Lang::enumKeys('compliance_status'), true) ? post('status') : $req['status'];
        DB::update('compliance_requirements', ['owner_id' => (int) post('owner_id') ?: null, 'status' => $st, 'notes' => trim((string) post('notes')) ?: null, 'updated_at' => DB::now()], 'id = ?', [$req['id']]);
        Audit::log('compliance.update', 'compliance', $req['id'], ['status' => $st]);
        if ((int) post('owner_id') && (int) post('owner_id') !== (int) $req['owner_id']) Notifier::send((int) post('owner_id'), 'compliance', _t('تم تعيينك مسؤولًا عن متطلب: ', 'You own requirement: ') . $req['code'], '', url('compliance/requirement', ['id' => $req['id']]));
        flash('success', _t('تم الحفظ', 'Saved'));
        redirect('compliance/requirement', ['id' => $req['id']]);
    }

    public function evidence(): void
    {
        require_perm('compliance.manage');
        $req = DB::row('SELECT * FROM compliance_requirements WHERE id = ?', [reqi('id')]);
        $type = in_array(post('evidence_type'), ['file', 'report', 'system_page'], true) ? post('evidence_type') : 'file';
        $row = ['requirement_id' => $req['id'], 'title' => trim((string) post('title')) ?: _t('دليل', 'Evidence'), 'evidence_type' => $type, 'notes' => trim((string) post('notes')) ?: null, 'review_status' => 'pending', 'created_by' => uid(), 'created_at' => DB::now(), 'is_demo' => 0];
        if ($type === 'file') {
            try { [$stored, $orig] = Upload::store($_FILES['file'] ?? [], 'evidence'); } catch (RuntimeException $e) { flash('error', $e->getMessage()); back(); }
            $row['file_name'] = $stored; $row['original_name'] = $orig;
        } elseif ($type === 'report') {
            $rep = DB::row('SELECT * FROM reports WHERE id = ?', [(int) post('report_id')]);
            if (!$rep) back();
            $row['report_id'] = $rep['id']; $row['is_demo'] = (int) $rep['is_demo'];
            if ($row['title'] === _t('دليل', 'Evidence')) $row['title'] = $rep['title'];
        } else {
            $r = (string) post('source_route');
            if (!preg_match('#^index\.php\?r=[a-z_]+/[a-z_]+#', $r)) { flash('error', _t('رابط صفحة غير صالح – يجب أن يبدأ بـ index.php?r=', 'Invalid page link')); back(); }
            $row['source_route'] = $r;
        }
        $id = DB::insert('compliance_evidence', $row);
        if ($req['status'] === 'not_started') DB::update('compliance_requirements', ['status' => 'in_progress'], 'id = ?', [$req['id']]);
        Audit::log('compliance.evidence', 'compliance', $req['id'], ['evidence' => $id]);
        flash('success', $row['is_demo'] ? _t('أُضيف الدليل لكنه مبني على بيانات افتراضية ولن يُحتسب', 'Added, but based on demo data – not counted') : _t('تمت إضافة الدليل – بانتظار المراجعة', 'Evidence added – pending review'));
        redirect('compliance/requirement', ['id' => $req['id']]);
    }

    public function review(): void
    {
        require_perm('compliance.manage');
        $e = DB::row('SELECT * FROM compliance_evidence WHERE id = ?', [reqi('eid')]);
        if (!$e) back();
        if (post('delete')) {
            if ($e['file_name']) { try { @unlink(Upload::path($e['file_name'])); } catch (RuntimeException $x) { } }
            DB::delete('compliance_evidence', 'id = ?', [$e['id']]);
        } else {
            $s = in_array(post('review_status'), ['approved', 'rejected', 'pending'], true) ? post('review_status') : 'pending';
            if ($s === 'approved' && $e['is_demo']) { flash('error', _t('لا يمكن اعتماد دليل مبني على بيانات افتراضية', 'Demo-based evidence cannot be approved')); back(); }
            DB::update('compliance_evidence', ['review_status' => $s, 'reviewed_by' => uid(), 'reviewed_at' => DB::now()], 'id = ?', [$e['id']]);
        }
        Audit::log('compliance.review', 'compliance', $e['requirement_id'], ['evidence' => $e['id'], 'action' => post('delete') ? 'delete' : post('review_status')]);
        redirect('compliance/requirement', ['id' => $e['requirement_id']]);
    }

    public function file(): void
    {
        require_perm('compliance.view');
        $e = DB::row('SELECT * FROM compliance_evidence WHERE id = ?', [reqi('eid')]);
        if (!$e || !$e['file_name']) back();
        $ext = strtolower(pathinfo($e['file_name'], PATHINFO_EXTENSION));
        $inline = in_array($ext, ['png', 'jpg', 'jpeg', 'gif', 'webp', 'pdf'], true);
        Upload::send($e['file_name'], $e['original_name'] ?: 'evidence.' . $ext, ['png' => 'image/png', 'jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'gif' => 'image/gif', 'webp' => 'image/webp', 'pdf' => 'application/pdf'][$ext] ?? 'application/octet-stream', $inline);
    }

    /** Export the complete evidence pack as a ZIP (index.html + files + rendered reports) */
    public function pack(): void
    {
        require_perm('compliance.manage');
        if (!class_exists('ZipArchive')) { flash('error', _t('امتداد ZIP غير متوفر على الخادم', 'ZIP extension not available')); back(); }
        $res = Compliance::evaluate();
        $tmp = tempnam(sys_get_temp_dir(), 'pgms');
        $zip = new ZipArchive();
        $zip->open($tmp, ZipArchive::OVERWRITE);
        $css = file_get_contents(ROOT . '/assets/css/app.css');
        $wrap = fn($title, $body) => '<!doctype html><html lang="' . lang() . '" dir="' . (is_rtl() ? 'rtl' : 'ltr') . '"><head><meta charset="utf-8"><title>' . h($title) . '</title><style>' . $css . ':root{--brand:' . h(setting('color_primary', '#0b5c4b')) . '}body{background:#fff;padding:20px}</style></head><body>' . $body . '</body></html>';
        $index = '<div class="report-doc"><div class="rh"><div><h1 style="color:var(--brand)">' . _t('حزمة أدلة الإثبات – معيار 5.11.2', 'Evidence pack – standard 5.11.2') . '</h1><div class="muted">' . h(setting('org_name_ar')) . ' · ' . date('Y-m-d H:i') . ' · ' . _t('الجاهزية الإجمالية', 'Overall readiness') . ': ' . Compliance::overall($res) . '%</div></div></div>';
        foreach ($res as $code => $r) {
            $index .= '<h2>' . h($code) . ' – ' . st('compliance_status', $r['req']['status']) . ' (' . $r['score'] . '%)</h2><p>' . h($r['req']['title']) . '</p><p class="muted">' . h($r['req']['evidence_needed']) . '</p><table class="tbl compact">';
            foreach ($r['checks'] as $c) $index .= '<tr><td>' . ($c['pass'] ? '✓' : '✗') . '</td><td>' . h($c['label']) . '</td><td>' . h($c['value']) . '</td></tr>';
            $index .= '</table><h3>' . _t('الأدلة المعتمدة', 'Approved evidence') . '</h3><ul>';
            $dir = preg_replace('/[^A-Za-z0-9._-]/', '_', $code);
            foreach (DB::all("SELECT * FROM compliance_evidence WHERE requirement_id = ? AND review_status = 'approved' AND is_demo = 0 ORDER BY id", [$r['req']['id']]) as $i => $e) {
                $n = $i + 1;
                if ($e['evidence_type'] === 'file' && $e['file_name']) {
                    try { $path = Upload::path($e['file_name']); $fname = "$dir/$n-" . preg_replace('/[^\p{L}\p{N}._-]/u', '_', (string) $e['original_name']); $zip->addFile($path, $fname); $index .= '<li><a href="' . h($fname) . '">' . h($e['title']) . '</a></li>'; } catch (RuntimeException $x) { }
                } elseif ($e['evidence_type'] === 'report' && $e['report_id']) {
                    $rep = DB::row('SELECT * FROM reports WHERE id = ?', [$e['report_id']]);
                    if ($rep) { $rep['d'] = json_decode($rep['data'], true); $html = View::fetch('reports/print', ['r' => $rep]); $fname = "$dir/$n-report-{$rep['id']}.html"; $zip->addFromString($fname, $wrap($rep['title'], $html)); $index .= '<li><a href="' . h($fname) . '">' . h($e['title']) . '</a> <small>(' . _t('تقرير مجمد صادر من النظام', 'frozen system report') . ' #' . $rep['id'] . ')</small></li>'; }
                } else {
                    $index .= '<li>' . h($e['title']) . ' – <code>' . h($e['source_route']) . '</code></li>';
                }
            }
            $index .= '</ul>';
        }
        // auto-generated system pages
        $ints = DB::all('SELECT * FROM integrations ORDER BY system_type'); $stats = [];
        foreach ($ints as $i) $stats[$i['id']] = DB::row("SELECT COUNT(*) n, SUM(CASE WHEN status = 'success' THEN 1 ELSE 0 END) ok, SUM(records) recs, MAX(created_at) last FROM integration_logs WHERE integration_id = ? AND is_test = 0 AND created_at >= ?", [$i['id'], date('Y-m-d', strtotime('-90 days'))]);
        $_GET['print'] = 1;
        $zip->addFromString('system/integrations.html', $wrap('integrations', View::fetch('integrations/evidence', ['ints' => $ints, 'stats' => $stats])));
        $zip->addFromString('system/roles-matrix.html', $wrap('roles', View::fetch('roles/matrix', RolesController::matrixData())));
        $index .= '<h2>' . _t('صفحات مولّدة من النظام', 'System-generated pages') . '</h2><ul><li><a href="system/integrations.html">' . _t('عمليات الربط والتكامل', 'Integration operations') . '</a></li><li><a href="system/roles-matrix.html">' . _t('مصفوفة الأدوار والصلاحيات', 'Roles & permissions matrix') . '</a></li></ul>';
        $index .= '<div class="stamp">' . _t('البيانات الافتراضية والتكاملات التجريبية مستبعدة من هذه الحزمة.', 'Demo data and test integrations are excluded.') . '</div></div>';
        $zip->addFromString('index.html', $wrap('5.11.2', $index));
        $zip->close();
        Audit::log('compliance.pack', 'compliance', null);
        header('Content-Type: application/zip');
        header('Content-Disposition: attachment; filename="DGA-5.11.2-evidence-' . date('Ymd') . '.zip"');
        header('Content-Length: ' . filesize($tmp));
        readfile($tmp);
        @unlink($tmp);
        exit;
    }
}
