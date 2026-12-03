<?php
/**
 * Generic approval engine: sequential (different step_order) and parallel (same step_order) steps,
 * any-of semantics when a step resolves to several users, delegation, return/reject, SLA escalation.
 */
class Workflow
{
    public static function entityLink(string $type, int $id, ?int $pid = null): string
    {
        switch ($type) {
            case 'request': return url('requests/view', ['id' => $id]);
            case 'charter': return url('projects/charter', ['id' => $pid]);
            case 'plan': return url('projects/plan', ['id' => $pid]);
            case 'deliverable': return url('deliverables/view', ['id' => $id]);
            case 'change': return url('crud/view', ['e' => 'changes', 'id' => $id]);
            case 'report': return url('reports/view', ['id' => $id]);
            case 'closure': return url('projects/closure', ['id' => $pid]);
        }
        return url('approvals/index');
    }

    public static function current(string $type, int $id): ?array
    {
        return DB::row('SELECT * FROM approvals WHERE entity_type = ? AND entity_id = ? ORDER BY id DESC LIMIT 1', [$type, $id]);
    }

    public static function findFlow(string $type, array $ctx): ?array
    {
        $flows = DB::all('SELECT * FROM approval_flows WHERE entity_type = ? AND is_active = 1 ORDER BY priority DESC, id', [$type]);
        $units = isset($ctx['unit_id']) && $ctx['unit_id'] ? self::ancestors((int) $ctx['unit_id']) : [];
        foreach ($flows as $f) {
            if ($f['unit_id'] && !in_array((int) $f['unit_id'], $units, true)) continue;
            if ($f['category_id'] && (int) $f['category_id'] !== (int) ($ctx['category_id'] ?? 0)) continue;
            $amt = (float) ($ctx['amount'] ?? 0);
            if ($f['min_amount'] !== null && $amt < (float) $f['min_amount']) continue;
            if ($f['max_amount'] !== null && $amt > (float) $f['max_amount']) continue;
            return $f;
        }
        return null;
    }

    private static function ancestors(int $unit): array
    {
        $out = [];
        while ($unit && !in_array($unit, $out, true)) { $out[] = $unit; $unit = (int) (Cache::unit($unit)['parent_id'] ?? 0); }
        return $out;
    }

    /** Resolve a step to user ids */
    public static function resolve(array $step, array $ctx): array
    {
        $ref = (string) $step['approver_ref'];
        $pid = (int) ($ctx['project_id'] ?? 0);
        switch ($step['approver_type']) {
            case 'user':
                return [(int) $ref];
            case 'role':
                $rid = (int) DB::val('SELECT id FROM roles WHERE code = ? OR id = ?', [$ref, (int) $ref]);
                $ids = [];
                foreach (DB::all('SELECT user_id, scope_type, scope_id FROM user_roles WHERE role_id = ?', [$rid]) as $g) {
                    if ($g['scope_type'] === 'system') { $ids[] = (int) $g['user_id']; continue; }
                    if ($g['scope_type'] === 'unit' && !empty($ctx['unit_id']) && in_array((int) $ctx['unit_id'], Cache::unitSubtree((int) $g['scope_id']), true)) { $ids[] = (int) $g['user_id']; continue; }
                    if ($pid) {
                        $ctxP = DB::row('SELECT p.id, p.owner_unit_id, p.program_id, p.portfolio_id, p.parent_id, pr.portfolio_id AS prog_portfolio FROM projects p LEFT JOIN programs pr ON pr.id = p.program_id WHERE p.id = ?', [$pid]);
                        if ($ctxP) {
                            $ctxP['units'] = [(int) $ctxP['owner_unit_id']];
                            if (Perm::covers(['scope' => $g['scope_type'], 'sid' => (int) $g['scope_id']], $ctxP)) $ids[] = (int) $g['user_id'];
                        }
                    }
                }
                return array_values(array_unique($ids));
            case 'project_role':
                if (!$pid) return [];
                $col = ['project_sponsor' => 'sponsor_id', 'project_owner' => 'owner_id', 'project_manager' => 'manager_id'][$ref] ?? null;
                $ids = DB::col('SELECT m.user_id FROM project_members m JOIN roles r ON r.id = m.role_id WHERE m.project_id = ? AND r.code = ?', [$pid, $ref]);
                if ($col) { $v = (int) DB::val("SELECT $col FROM projects WHERE id = ?", [$pid]); if ($v) $ids[] = $v; }
                return array_values(array_unique(array_map('intval', $ids)));
            case 'unit_manager':
                foreach (self::ancestors((int) ($ctx['unit_id'] ?? 0)) as $u) {
                    $m = (int) (Cache::unit($u)['manager_id'] ?? 0);
                    if ($m) return [$m];
                }
                return [];
            case 'requester_manager':
                $m = (int) DB::val('SELECT manager_id FROM users WHERE id = ?', [(int) ($ctx['requester_id'] ?? 0)]);
                return $m ? [$m] : [];
        }
        return [];
    }

    /**
     * Start an approval. Returns status: 'pending' | 'approved' (no flow configured).
     * $ctx: project_id, unit_id, category_id, amount, requester_id
     */
    public static function start(string $type, int $entityId, string $title, array $ctx = []): string
    {
        $cur = self::current($type, $entityId);
        if ($cur && $cur['status'] === 'pending') return 'pending';

        $flow = self::findFlow($type, $ctx);
        $steps = $flow ? DB::all('SELECT * FROM approval_flow_steps WHERE flow_id = ? ORDER BY step_order, id', [$flow['id']]) : [];
        $aid = DB::insert('approvals', [
            'entity_type' => $type, 'entity_id' => $entityId, 'project_id' => $ctx['project_id'] ?? null, 'flow_id' => $flow['id'] ?? null,
            'title' => $title, 'status' => 'pending', 'current_order' => 0, 'submitted_by' => uid() ?: null, 'submitted_at' => DB::now(),
        ]);
        $created = 0;
        foreach ($steps as $s) {
            $users = self::resolve($s, $ctx);
            if (!$users) { // fallback: PMO manager so nothing gets stuck
                $users = self::resolve(['approver_type' => 'role', 'approver_ref' => 'pmo_manager'], $ctx);
            }
            foreach ($users as $u) {
                DB::insert('approval_actions', ['approval_id' => $aid, 'step_id' => $s['id'], 'step_order' => $s['step_order'], 'step_name' => $s['name'], 'approver_id' => $u, 'status' => 'waiting', 'due_at' => null]);
                $created++;
            }
        }
        Audit::log('approval.submit', $type, $entityId, ['approval' => $aid, 'flow' => $flow['name'] ?? null]);
        if (!$created) {
            DB::update('approvals', ['status' => 'approved', 'closed_at' => DB::now()], 'id = ?', [$aid]);
            DB::insert('approval_actions', ['approval_id' => $aid, 'step_order' => 1, 'step_name' => _t('اعتماد تلقائي - لا يوجد مسار مُعرّف', 'Auto-approved – no workflow configured'), 'approver_id' => uid() ?: null, 'status' => 'approved', 'acted_by' => uid() ?: null, 'acted_at' => DB::now()]);
            self::apply($type, $entityId, 'approved', $aid);
            return 'approved';
        }
        self::advance($aid);
        return 'pending';
    }

    /** Activate the next step order that has waiting actions */
    private static function advance(int $aid): void
    {
        $a = DB::row('SELECT * FROM approvals WHERE id = ?', [$aid]);
        $next = DB::val("SELECT MIN(step_order) FROM approval_actions WHERE approval_id = ? AND status = 'waiting'", [$aid]);
        if ($next === null) {
            DB::update('approvals', ['status' => 'approved', 'closed_at' => DB::now()], 'id = ?', [$aid]);
            Audit::log('approval.approved', $a['entity_type'], $a['entity_id'], ['approval' => $aid]);
            self::apply($a['entity_type'], (int) $a['entity_id'], 'approved', $aid);
            if ($a['submitted_by']) Notifier::send((int) $a['submitted_by'], 'approval', _t('تم الاعتماد: ', 'Approved: ') . $a['title'], '', self::entityLink($a['entity_type'], (int) $a['entity_id'], (int) $a['project_id']));
            return;
        }
        $sla = (int) DB::val('SELECT MAX(s.sla_days) FROM approval_actions x LEFT JOIN approval_flow_steps s ON s.id = x.step_id WHERE x.approval_id = ? AND x.step_order = ?', [$aid, $next]) ?: (int) Settings::get('default_sla_days', 3);
        DB::update('approvals', ['current_order' => $next], 'id = ?', [$aid]);
        foreach (DB::all("SELECT * FROM approval_actions WHERE approval_id = ? AND step_order = ? AND status = 'waiting'", [$aid, $next]) as $x) {
            DB::update('approval_actions', ['status' => 'pending', 'due_at' => date('Y-m-d H:i:s', strtotime("+$sla days"))], 'id = ?', [$x['id']]);
            Notifier::send((int) $x['approver_id'], 'approval', _t('مطلوب اعتمادك: ', 'Approval required: ') . $a['title'], st('entity_type', $a['entity_type']), url('approvals/view', ['id' => $aid]));
            foreach (DB::col('SELECT delegate_id FROM delegations WHERE user_id = ? AND is_active = 1 AND date_from <= ? AND date_to >= ?', [$x['approver_id'], DB::today(), DB::today()]) as $d) {
                Notifier::send((int) $d, 'approval', _t('(بالتفويض) مطلوب اعتماد: ', '(Delegated) Approval required: ') . $a['title'], '', url('approvals/view', ['id' => $aid]));
            }
        }
    }

    /** Can user act on this action (owner or active delegate)? */
    public static function canAct(array $action, int $userId): bool
    {
        if ($action['status'] !== 'pending') return false;
        if ((int) $action['approver_id'] === $userId) return true;
        return (bool) DB::val('SELECT COUNT(*) FROM delegations WHERE user_id = ? AND delegate_id = ? AND is_active = 1 AND date_from <= ? AND date_to >= ?', [$action['approver_id'], $userId, DB::today(), DB::today()]);
    }

    public static function act(int $actionId, string $decision, string $comment = ''): bool
    {
        $x = DB::row('SELECT * FROM approval_actions WHERE id = ?', [$actionId]);
        if (!$x || !self::canAct($x, uid()) || !in_array($decision, ['approved', 'rejected', 'returned'], true)) return false;
        if ($decision !== 'approved' && trim($comment) === '') return false;
        $a = DB::row('SELECT * FROM approvals WHERE id = ?', [$x['approval_id']]);
        DB::update('approval_actions', ['status' => $decision, 'comment' => $comment, 'acted_by' => uid(), 'acted_at' => DB::now()], 'id = ?', [$actionId]);
        Audit::log('approval.' . $decision, $a['entity_type'], $a['entity_id'], ['approval' => $a['id'], 'step' => $x['step_name'], 'comment' => $comment, 'on_behalf_of' => (int) $x['approver_id'] !== uid() ? $x['approver_id'] : null]);

        if ($decision !== 'approved') {
            DB::update('approval_actions', ['status' => 'skipped'], "approval_id = ? AND status IN ('pending','waiting')", [$a['id']]);
            DB::update('approvals', ['status' => $decision, 'closed_at' => DB::now()], 'id = ?', [$a['id']]);
            self::apply($a['entity_type'], (int) $a['entity_id'], $decision, (int) $a['id']);
            if ($a['submitted_by']) Notifier::send((int) $a['submitted_by'], 'approval', st('approval_status', $decision) . ': ' . $a['title'], $comment, self::entityLink($a['entity_type'], (int) $a['entity_id'], (int) $a['project_id']));
            return true;
        }
        // any-of: one decision completes this step group
        if ($x['step_id']) DB::update('approval_actions', ['status' => 'skipped'], "approval_id = ? AND step_id = ? AND status = 'pending' AND id <> ?", [$a['id'], $x['step_id'], $actionId]);
        $open = (int) DB::val("SELECT COUNT(*) FROM approval_actions WHERE approval_id = ? AND step_order = ? AND status = 'pending'", [$a['id'], $x['step_order']]);
        if ($open === 0) self::advance((int) $a['id']);
        return true;
    }

    public static function cancel(int $approvalId): void
    {
        DB::update('approval_actions', ['status' => 'skipped'], "approval_id = ? AND status IN ('pending','waiting')", [$approvalId]);
        DB::update('approvals', ['status' => 'cancelled', 'closed_at' => DB::now()], 'id = ?', [$approvalId]);
        Audit::log('approval.cancel', 'approval', $approvalId);
    }

    /** Apply the business effect of a final decision */
    public static function apply(string $type, int $id, string $status, int $aid): void
    {
        $now = DB::now();
        switch ($type) {
            case 'request':
                DB::update('project_requests', ['status' => $status, 'updated_at' => $now], 'id = ?', [$id]);
                break;
            case 'charter':
                $c = DB::row('SELECT * FROM project_charters WHERE id = ?', [$id]);
                DB::update('project_charters', ['status' => $status, 'approved_at' => $status === 'approved' ? $now : null], 'id = ?', [$id]);
                if ($c && $status === 'approved') Lifecycle::autoAdvance((int) $c['project_id']);
                break;
            case 'plan':
                DB::update('projects', ['plan_status' => $status], 'id = ?', [$id]);
                if ($status === 'approved') {
                    Baseline::create($id, _t('خط أساسي معتمد', 'Approved baseline'));
                    $p = DB::row('SELECT status FROM projects WHERE id = ?', [$id]);
                    if ($p && $p['status'] === 'planning') DB::update('projects', ['status' => 'active', 'actual_start' => DB::today()], 'id = ?', [$id]);
                    Lifecycle::autoAdvance($id);
                }
                break;
            case 'deliverable':
                $map = ['approved' => 'accepted', 'rejected' => 'rejected', 'returned' => 'returned'];
                DB::update('deliverables', ['status' => $map[$status] ?? $status, 'accepted_at' => $status === 'approved' ? $now : null], 'id = ?', [$id]);
                $pid = (int) DB::val('SELECT project_id FROM deliverables WHERE id = ?', [$id]);
                if ($pid) { Progress::recalcProject($pid); Lifecycle::autoAdvance($pid); }
                break;
            case 'change':
                $cr = DB::row('SELECT * FROM change_requests WHERE id = ?', [$id]);
                DB::update('change_requests', ['status' => $status, 'decided_at' => $now], 'id = ?', [$id]);
                if ($cr && $status === 'approved') {
                    $p = DB::row('SELECT * FROM projects WHERE id = ?', [$cr['project_id']]);
                    $upd = [];
                    if ((int) $cr['impact_schedule_days'] !== 0 && $p['end_date']) $upd['end_date'] = date('Y-m-d', strtotime($p['end_date'] . ' ' . ((int) $cr['impact_schedule_days'] >= 0 ? '+' : '') . (int) $cr['impact_schedule_days'] . ' days'));
                    if ((float) $cr['impact_cost'] != 0) $upd['budget_approved'] = (float) $p['budget_approved'] + (float) $cr['impact_cost'];
                    if ($upd) DB::update('projects', $upd, 'id = ?', [$cr['project_id']]);
                    DB::update('change_requests', ['status' => 'implemented'], 'id = ?', [$id]);
                    Audit::log('change.applied', 'project', $cr['project_id'], $upd);
                    Progress::recalcProject((int) $cr['project_id']);
                }
                break;
            case 'report':
                DB::update('reports', ['status' => $status === 'approved' ? 'approved' : ($status === 'returned' ? 'returned' : 'draft'), 'approved_at' => $status === 'approved' ? $now : null], 'id = ?', [$id]);
                break;
            case 'closure':
                if ($status === 'approved') {
                    DB::update('projects', ['status' => 'closed', 'actual_end' => DB::today()], 'id = ?', [$id]);
                    $last = DB::val('SELECT ph.id FROM lifecycle_phases ph JOIN projects p ON p.template_id = ph.template_id WHERE p.id = ? ORDER BY ph.sort DESC LIMIT 1', [$id]);
                    if ($last) DB::update('projects', ['phase_id' => $last], 'id = ?', [$id]);
                    Progress::recalcProject($id);
                }
                break;
        }
    }

    /** SLA escalation (called from scheduler) */
    public static function escalate(): int
    {
        $n = 0;
        foreach (DB::all("SELECT x.*, a.title, a.id AS aid FROM approval_actions x JOIN approvals a ON a.id = x.approval_id WHERE x.status = 'pending' AND x.escalated = 0 AND x.due_at < ?", [DB::now()]) as $x) {
            $mgr = (int) DB::val('SELECT manager_id FROM users WHERE id = ?', [$x['approver_id']]);
            $targets = array_filter([$mgr, (int) $x['approver_id']]);
            foreach (self::resolve(['approver_type' => 'role', 'approver_ref' => 'pmo_manager'], []) as $pm) $targets[] = $pm;
            foreach (array_unique($targets) as $t) {
                Notifier::send($t, 'escalation', _t('تصعيد: اعتماد متأخر - ', 'Escalation: overdue approval – ') . $x['title'], _t('المعتمِد: ', 'Approver: ') . user_name((int) $x['approver_id']), url('approvals/view', ['id' => $x['aid']]));
            }
            DB::update('approval_actions', ['escalated' => 1], 'id = ?', [$x['id']]);
            $n++;
        }
        return $n;
    }
}
