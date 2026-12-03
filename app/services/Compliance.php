<?php
/**
 * DGA digital transformation standard 5.11.2 – automatic assessment from REAL (non-demo) data only.
 * Test integrations and demo records never count as evidence.
 */
class Compliance
{
    const RECENT_DAYS = 180;

    public static function evaluate(): array
    {
        $since = date('Y-m-d H:i:s', strtotime('-' . self::RECENT_DAYS . ' days'));
        $since90 = date('Y-m-d H:i:s', strtotime('-90 days'));
        $reqs = DB::map('SELECT * FROM compliance_requirements ORDER BY code', [], 'code');
        $ev = function ($rid) {
            return [(int) DB::val("SELECT COUNT(*) FROM compliance_evidence WHERE requirement_id = ? AND review_status = 'approved' AND is_demo = 0", [$rid]),
                (int) DB::val('SELECT COUNT(*) FROM compliance_evidence WHERE requirement_id = ? AND is_demo = 0', [$rid])];
        };
        $out = [];
        foreach ($reqs as $code => $r) {
            $checks = [];
            $add = function ($label, $value, $pass) use (&$checks) { $checks[] = ['label' => $label, 'value' => $value, 'pass' => (bool) $pass]; };
            switch (substr($code, -1)) {
                case '1':
                    $n = (int) DB::val("SELECT COUNT(*) FROM project_requests WHERE is_demo = 0 AND status <> 'draft' AND created_at >= ?", [$since]); $add(_t('طلبات مشاريع مقدمة إلكترونيًا (آخر 6 أشهر)', 'Requests submitted electronically (6 months)'), $n, $n >= 1);
                    $n = (int) DB::val('SELECT COUNT(DISTINCT t.project_id) FROM tasks t JOIN projects p ON p.id = t.project_id WHERE p.is_demo = 0 AND t.start_date IS NOT NULL AND t.end_date IS NOT NULL'); $add(_t('مشاريع مخططة بجداول زمنية ومهام', 'Projects planned with schedules & tasks'), $n, $n >= 1);
                    $n = (int) DB::val("SELECT COUNT(*) FROM projects WHERE is_demo = 0 AND status NOT IN ('closed','cancelled') AND last_update_at >= ?", [date('Y-m-d H:i:s', strtotime('-30 days'))]); $add(_t('مشاريع تمت متابعتها وتحديثها خلال 30 يومًا', 'Projects updated in last 30 days'), $n, $n >= 1);
                    $n = (int) DB::val('SELECT COUNT(*) FROM reports WHERE is_demo = 0 AND generated_at >= ?', [$since]); $add(_t('تقارير صادرة من النظام', 'Reports issued from the system'), $n, $n >= 1);
                    $n = (int) DB::val("SELECT COUNT(*) FROM deliverables d JOIN projects p ON p.id = d.project_id WHERE p.is_demo = 0 AND d.status IN ('submitted','accepted','returned','rejected')"); $add(_t('مخرجات مُسلَّمة إلكترونيًا عبر النظام', 'Deliverables handed over electronically'), $n, $n >= 1);
                    break;
                case '2':
                    foreach (Lang::enumOptions('system_type') as $k => $label) {
                        if ($k === 'other') continue;
                        $n = (int) DB::val("SELECT COUNT(*) FROM integrations i WHERE i.system_type = ? AND i.mode = 'live' AND i.status = 'active' AND EXISTS (SELECT 1 FROM integration_logs l WHERE l.integration_id = i.id AND l.is_test = 0 AND l.status = 'success' AND l.created_at >= ?)", [$k, $since90]);
                        $prep = (int) DB::val('SELECT COUNT(*) FROM integrations WHERE system_type = ?', [$k]);
                        $add(_t('ربط فعلي نشط مع: ', 'Live active integration with: ') . $label, $n ? _t('فعلي', 'Live') : ($prep ? _t('مُجهَّز فقط (لا يُحتسب)', 'Prepared only (not counted)') : _t('غير موجود', 'None')), $n >= 1);
                    }
                    break;
                case '3':
                    $n = (int) DB::val('SELECT COUNT(DISTINCT role_id) FROM role_permissions'); $add(_t('أدوار مُعرَّفة بصلاحيات محددة', 'Roles with defined permissions'), $n, $n >= 5);
                    $n = (int) DB::val("SELECT COUNT(*) FROM (SELECT m.project_id FROM project_members m JOIN projects p ON p.id = m.project_id WHERE p.is_demo = 0 GROUP BY m.project_id HAVING COUNT(DISTINCT m.role_id) >= 2) x"); $add(_t('مشاريع فعلية لفرقها أدوار متمايزة', 'Real projects with differentiated team roles'), $n, $n >= 1);
                    $n = (int) DB::val("SELECT COUNT(*) FROM user_roles ur JOIN users u ON u.id = ur.user_id WHERE ur.scope_type IN ('unit','portfolio','program') AND u.is_demo = 0"); $add(_t('صلاحيات مقيدة بنطاق الإدارات/المحافظ', 'Unit/portfolio-scoped permissions'), $n, $n >= 1);
                    $n = (int) DB::val("SELECT COUNT(*) FROM audit_log WHERE action LIKE 'perm.%' OR action LIKE 'member.%' OR action LIKE 'role.%'"); $add(_t('تغييرات الصلاحيات موثقة في سجل التدقيق', 'Permission changes audited'), $n, $n >= 1);
                    break;
                case '4':
                    $n = (int) DB::val("SELECT COUNT(*) FROM reports WHERE is_demo = 0 AND status = 'approved' AND report_type IN ('project','milestones') AND generated_at >= ?", [$since]); $add(_t('تقارير دورية معتمدة تتضمن المعالم والمخرجات (آخر 6 أشهر)', 'Approved periodic reports with milestones & deliverables'), $n, $n >= 3);
                    $withMs = 0;
                    foreach (DB::all("SELECT data FROM reports WHERE is_demo = 0 AND report_type IN ('project','milestones') AND generated_at >= ?", [$since]) as $rr) {
                        $d = json_decode($rr['data'], true);
                        $ms = $d['kind'] === 'project' ? $d['milestones'] : array_merge([], ...array_map(fn($p) => $p['milestones'], $d['projects'] ?? []));
                        if ($ms && array_filter($ms, fn($m) => !empty($m['deliverables']))) $withMs++;
                    }
                    $add(_t('تقارير توضح نسبة إنجاز كل معلم وكل مخرج', 'Reports showing each milestone & deliverable %'), $withMs, $withMs >= 3);
                    $n = (int) DB::val("SELECT COUNT(DISTINCT period_start) FROM reports WHERE is_demo = 0 AND report_type IN ('project','milestones') AND generated_at >= ?", [$since]); $add(_t('انتظام الإصدار (فترات مختلفة)', 'Regularity (distinct periods)'), $n, $n >= 2);
                    break;
            }
            [$approvedEv, $allEv] = $ev($r['id']);
            $need = (int) $r['evidence_count'];
            $add(_t('مستندات الإثبات المعتمدة', 'Approved evidence documents') . " ($need)", "$approvedEv / $need", $approvedEv >= $need);
            $pass = count(array_filter($checks, fn($c) => $c['pass']));
            $score = $checks ? (int) round(100 * $pass / count($checks)) : 0;
            $out[$code] = ['req' => $r, 'checks' => $checks, 'score' => $score, 'evidence' => $allEv, 'evidence_approved' => $approvedEv, 'suggested' => $score === 100 ? 'met' : ($score >= 50 ? 'in_progress' : 'gap')];
        }
        return $out;
    }

    public static function overall(array $res): int
    {
        return $res ? (int) round(array_sum(array_column($res, 'score')) / count($res)) : 0;
    }
}
