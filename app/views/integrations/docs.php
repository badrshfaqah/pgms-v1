<?php $base = rtrim((string) setting('base_url', ''), '/') ?: '{BASE_URL}'; ?>
<div class="ph"><div><h1><?= _t('توثيق واجهات API (الإصدار 1)', 'API documentation (v1)') ?></h1><div class="sub"><?= _t('واجهات REST بصيغة JSON تعمل على أي استضافة دون إعادة كتابة الروابط', 'JSON REST API that works on any host without URL rewriting') ?></div></div></div>
<div class="card"><div class="card-b" dir="ltr" style="text-align:left">
<h3>Authentication</h3><pre><code>Authorization: Bearer pgms_xxxxxxxx      (or header  X-API-Key: pgms_xxxxxxxx)</code></pre>
<p>Base URL: <code><?= h($base) ?>/index.php?r=api/v1/&lt;resource&gt;</code></p>
<table class="tbl compact"><thead><tr><th>Method</th><th>Resource</th><th>Scope</th><th>Purpose</th></tr></thead>
<tr><td>GET</td><td><code>ping</code></td><td>—</td><td>Health check</td></tr>
<tr><td>GET</td><td><code>projects</code></td><td>read</td><td>Project status feed (progress planned/actual/approved, dates, budget, strategic refs)</td></tr>
<tr><td>GET</td><td><code>projects/{code}</code>, <code>projects/{code}/milestones</code></td><td>read</td><td>Single project / milestones with deliverables</td></tr>
<tr><td>GET</td><td><code>progress</code></td><td>read</td><td>Organisation weighted progress</td></tr>
<tr><td>POST</td><td><code>strategy/objectives</code></td><td>strategy</td><td>Upsert objectives &amp; KPIs (by external_ref) from the strategy system</td></tr>
<tr><td>POST</td><td><code>finance/costs</code></td><td>finance</td><td>Commitments / expenses / payments per project code</td></tr>
<tr><td>POST</td><td><code>procurement/contracts</code></td><td>procurement</td><td>Contracts &amp; vendors per project code</td></tr>
<tr><td>POST</td><td><code>hr/employees</code></td><td>hr</td><td>Employees, units and line managers</td></tr>
<tr><td>GET</td><td><code>audit/events?since=YYYY-MM-DD</code>, <code>approvals</code></td><td>audit</td><td>Audit trail &amp; approvals for control/audit systems</td></tr></table>
<h3>Examples</h3>
<pre><code>curl -H "Authorization: Bearer $TOKEN" "<?= h($base) ?>/index.php?r=api/v1/projects"

curl -X POST -H "Authorization: Bearer $TOKEN" -H "Content-Type: application/json" \
  "<?= h($base) ?>/index.php?r=api/v1/finance/costs" \
  -d '[{"project_code":"PRJ-2026-001","type":"payment","amount":250000,"date":"2026-12-01","description":"Invoice 42","external_ref":"ERP-INV-42"}]'

curl -X POST ... "r=api/v1/procurement/contracts" -d '[{"project_code":"PRJ-2026-001","contract_no":"C-77","vendor":"ACME","value":1200000,"start_date":"2026-01-01","end_date":"2026-12-31"}]'
curl -X POST ... "r=api/v1/hr/employees" -d '[{"employee_no":"10045","full_name_ar":"...","email":"x@sba.sa","unit_code":"IT","manager_employee_no":"10001"}]'
curl -X POST ... "r=api/v1/strategy/objectives" -d '[{"external_ref":"SO-1","code":"SO1","name":"...","kpis":[{"external_ref":"K1","name":"...","target":80,"actual":55}]}]'</code></pre>
<p>Every call is logged in the Integration Center with record counts and result. Calls made with a token linked to an integration in <b>test</b> mode are flagged as test and never counted as compliance evidence.</p>
<h3>Outbound</h3><p>For each integration with an endpoint URL, "Push project feed" POSTs <code>{"source":"PGMS","generated_at":..., "projects":[...]}</code> using the configured authentication.</p>
</div></div>
