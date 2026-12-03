-- PGMS schema (MySQL 5.7+ / MariaDB 10.3+). utf8mb4.
-- Each statement ends with ";" on its own line end. Indexes are separate statements (portable).

CREATE TABLE settings (
  k VARCHAR(100) NOT NULL PRIMARY KEY,
  v TEXT
);

CREATE TABLE org_unit_types (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50) NOT NULL,
  name_ar VARCHAR(150) NOT NULL,
  name_en VARCHAR(150),
  sort INT DEFAULT 0
);

CREATE TABLE org_units (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  type_id INT NULL,
  code VARCHAR(50),
  name_ar VARCHAR(200) NOT NULL,
  name_en VARCHAR(200),
  manager_id INT NULL,
  is_pmo TINYINT DEFAULT 0,
  is_active TINYINT DEFAULT 1,
  sort INT DEFAULT 0
);
CREATE INDEX idx_units_parent ON org_units(parent_id);

CREATE TABLE users (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100) NOT NULL,
  email VARCHAR(190),
  password_hash VARCHAR(255) NOT NULL,
  full_name_ar VARCHAR(200) NOT NULL,
  full_name_en VARCHAR(200),
  job_title VARCHAR(200),
  employee_no VARCHAR(50),
  phone VARCHAR(50),
  unit_id INT NULL,
  manager_id INT NULL,
  lang VARCHAR(5) DEFAULT 'ar',
  is_active TINYINT DEFAULT 1,
  is_external TINYINT DEFAULT 0,
  is_demo TINYINT DEFAULT 0,
  must_change_password TINYINT DEFAULT 0,
  failed_attempts INT DEFAULT 0,
  locked_until DATETIME NULL,
  last_login_at DATETIME NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL
);
CREATE UNIQUE INDEX uq_users_username ON users(username);
CREATE INDEX idx_users_unit ON users(unit_id);

CREATE TABLE roles (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(60) NOT NULL,
  name_ar VARCHAR(150) NOT NULL,
  name_en VARCHAR(150),
  description TEXT,
  scope_level VARCHAR(20) DEFAULT 'system',
  is_system TINYINT DEFAULT 0,
  sort INT DEFAULT 0
);
CREATE UNIQUE INDEX uq_roles_code ON roles(code);

CREATE TABLE role_permissions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  role_id INT NOT NULL,
  perm VARCHAR(80) NOT NULL
);
CREATE INDEX idx_roleperm_role ON role_permissions(role_id);

CREATE TABLE user_roles (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  role_id INT NOT NULL,
  scope_type VARCHAR(20) NOT NULL DEFAULT 'system',
  scope_id INT NULL,
  created_by INT NULL,
  created_at DATETIME NULL
);
CREATE INDEX idx_userroles_user ON user_roles(user_id);

CREATE TABLE delegations (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  delegate_id INT NOT NULL,
  date_from DATE NOT NULL,
  date_to DATE NOT NULL,
  reason VARCHAR(255),
  is_active TINYINT DEFAULT 1
);

CREATE TABLE lookups (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  type VARCHAR(50) NOT NULL,
  code VARCHAR(50),
  name_ar VARCHAR(150) NOT NULL,
  name_en VARCHAR(150),
  color VARCHAR(20),
  sort INT DEFAULT 0,
  is_active TINYINT DEFAULT 1
);
CREATE INDEX idx_lookups_type ON lookups(type);

CREATE TABLE portfolios (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50),
  name_ar VARCHAR(200) NOT NULL,
  name_en VARCHAR(200),
  description TEXT,
  owner_id INT NULL,
  unit_id INT NULL,
  is_demo TINYINT DEFAULT 0,
  created_at DATETIME NULL
);

CREATE TABLE programs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  portfolio_id INT NULL,
  code VARCHAR(50),
  name_ar VARCHAR(200) NOT NULL,
  name_en VARCHAR(200),
  description TEXT,
  manager_id INT NULL,
  is_demo TINYINT DEFAULT 0,
  created_at DATETIME NULL
);

CREATE TABLE lifecycle_templates (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name_ar VARCHAR(150) NOT NULL,
  name_en VARCHAR(150),
  is_default TINYINT DEFAULT 0
);

CREATE TABLE lifecycle_phases (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  template_id INT NOT NULL,
  sort INT DEFAULT 0,
  code VARCHAR(50),
  name_ar VARCHAR(150) NOT NULL,
  name_en VARCHAR(150),
  gate_rule VARCHAR(50) DEFAULT 'none'
);

CREATE TABLE strategic_objectives (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  parent_id INT NULL,
  code VARCHAR(50),
  name_ar VARCHAR(255) NOT NULL,
  name_en VARCHAR(255),
  perspective VARCHAR(100),
  external_ref VARCHAR(100),
  is_active TINYINT DEFAULT 1
);

CREATE TABLE kpis (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  objective_id INT NULL,
  name VARCHAR(255) NOT NULL,
  unit VARCHAR(50),
  baseline DECIMAL(15,2) NULL,
  target DECIMAL(15,2) NULL,
  actual DECIMAL(15,2) NULL,
  external_ref VARCHAR(100),
  updated_at DATETIME NULL
);

CREATE TABLE project_requests (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  ref_no VARCHAR(50),
  title VARCHAR(255) NOT NULL,
  unit_id INT NULL,
  requested_by INT NULL,
  category_id INT NULL,
  objective_id INT NULL,
  objectives TEXT,
  justification TEXT,
  scope TEXT,
  beneficiary VARCHAR(255),
  est_budget DECIMAL(15,2) DEFAULT 0,
  est_duration_months INT DEFAULT 0,
  impact TEXT,
  priority_score DECIMAL(6,2) DEFAULT 0,
  status VARCHAR(30) DEFAULT 'draft',
  review_notes TEXT,
  project_id INT NULL,
  is_demo TINYINT DEFAULT 0,
  submitted_at DATETIME NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL
);

CREATE TABLE scoring_criteria (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name_ar VARCHAR(200) NOT NULL,
  name_en VARCHAR(200),
  weight DECIMAL(6,2) DEFAULT 0,
  is_active TINYINT DEFAULT 1
);

CREATE TABLE request_scores (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  request_id INT NOT NULL,
  criterion_id INT NOT NULL,
  score INT DEFAULT 0,
  user_id INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE projects (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(50),
  name_ar VARCHAR(255) NOT NULL,
  name_en VARCHAR(255),
  description TEXT,
  parent_id INT NULL,
  program_id INT NULL,
  portfolio_id INT NULL,
  category_id INT NULL,
  owner_unit_id INT NULL,
  sponsor_id INT NULL,
  owner_id INT NULL,
  manager_id INT NULL,
  template_id INT NULL,
  phase_id INT NULL,
  status VARCHAR(30) DEFAULT 'planning',
  health VARCHAR(10) DEFAULT 'green',
  priority VARCHAR(20) DEFAULT 'medium',
  start_date DATE NULL,
  end_date DATE NULL,
  actual_start DATE NULL,
  actual_end DATE NULL,
  budget_estimated DECIMAL(15,2) DEFAULT 0,
  budget_approved DECIMAL(15,2) DEFAULT 0,
  progress_method VARCHAR(20) DEFAULT 'milestones',
  weight DECIMAL(8,2) DEFAULT 1,
  progress_planned DECIMAL(6,2) DEFAULT 0,
  progress_actual DECIMAL(6,2) DEFAULT 0,
  progress_approved DECIMAL(6,2) DEFAULT 0,
  spi DECIMAL(6,3) NULL,
  forecast_end DATE NULL,
  plan_status VARCHAR(20) DEFAULT 'draft',
  last_update_at DATETIME NULL,
  request_id INT NULL,
  is_demo TINYINT DEFAULT 0,
  created_by INT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL
);
CREATE INDEX idx_projects_program ON projects(program_id);
CREATE INDEX idx_projects_unit ON projects(owner_unit_id);

CREATE TABLE project_units (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  unit_id INT NOT NULL
);

CREATE TABLE project_objectives (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  objective_id INT NOT NULL,
  contribution DECIMAL(6,2) DEFAULT 100
);

CREATE TABLE project_teams (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  name VARCHAR(150) NOT NULL,
  lead_id INT NULL,
  unit_id INT NULL
);

CREATE TABLE project_members (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  user_id INT NOT NULL,
  role_id INT NOT NULL,
  team_id INT NULL,
  allocation INT DEFAULT 100,
  created_at DATETIME NULL
);
CREATE INDEX idx_members_project ON project_members(project_id);
CREATE INDEX idx_members_user ON project_members(user_id);

CREATE TABLE project_charters (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  objectives TEXT,
  scope TEXT,
  out_of_scope TEXT,
  stakeholders TEXT,
  deliverables_summary TEXT,
  success_criteria TEXT,
  assumptions TEXT,
  constraints_text TEXT,
  budget_note TEXT,
  status VARCHAR(20) DEFAULT 'draft',
  version INT DEFAULT 1,
  approved_at DATETIME NULL,
  updated_at DATETIME NULL
);

CREATE TABLE milestones (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  weight DECIMAL(8,2) DEFAULT 1,
  owner_id INT NULL,
  start_date DATE NULL,
  planned_date DATE NULL,
  actual_date DATE NULL,
  status VARCHAR(20) DEFAULT 'pending',
  progress_planned DECIMAL(6,2) DEFAULT 0,
  progress_actual DECIMAL(6,2) DEFAULT 0,
  progress_approved DECIMAL(6,2) DEFAULT 0,
  sort INT DEFAULT 0
);
CREATE INDEX idx_ms_project ON milestones(project_id);

CREATE TABLE deliverables (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  milestone_id INT NULL,
  name VARCHAR(255) NOT NULL,
  description TEXT,
  weight DECIMAL(8,2) DEFAULT 1,
  owner_id INT NULL,
  beneficiary_unit_id INT NULL,
  acceptance_criteria TEXT,
  start_date DATE NULL,
  due_date DATE NULL,
  delivered_at DATETIME NULL,
  accepted_at DATETIME NULL,
  status VARCHAR(20) DEFAULT 'not_started',
  progress_manual DECIMAL(6,2) DEFAULT 0,
  progress_planned DECIMAL(6,2) DEFAULT 0,
  progress_actual DECIMAL(6,2) DEFAULT 0,
  sort INT DEFAULT 0
);
CREATE INDEX idx_dlv_project ON deliverables(project_id);

CREATE TABLE tasks (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  parent_id INT NULL,
  deliverable_id INT NULL,
  wbs_code VARCHAR(50),
  name VARCHAR(255) NOT NULL,
  description TEXT,
  assignee_id INT NULL,
  team_id INT NULL,
  priority VARCHAR(20) DEFAULT 'medium',
  status VARCHAR(20) DEFAULT 'todo',
  start_date DATE NULL,
  end_date DATE NULL,
  actual_start DATE NULL,
  actual_end DATE NULL,
  weight DECIMAL(8,2) DEFAULT 1,
  progress DECIMAL(6,2) DEFAULT 0,
  est_hours DECIMAL(8,2) DEFAULT 0,
  source VARCHAR(30),
  sort INT DEFAULT 0,
  created_by INT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL
);
CREATE INDEX idx_tasks_project ON tasks(project_id);
CREATE INDEX idx_tasks_assignee ON tasks(assignee_id);

CREATE TABLE task_dependencies (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  task_id INT NOT NULL,
  depends_on_id INT NOT NULL,
  dep_type VARCHAR(5) DEFAULT 'FS'
);

CREATE TABLE task_comments (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  task_id INT NOT NULL,
  user_id INT NOT NULL,
  kind VARCHAR(20) DEFAULT 'comment',
  body TEXT,
  created_at DATETIME NULL
);

CREATE TABLE raci (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  item_type VARCHAR(20) NOT NULL,
  item_id INT NOT NULL,
  user_id INT NOT NULL,
  letter VARCHAR(1) NOT NULL
);

CREATE TABLE baselines (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  version INT DEFAULT 1,
  name VARCHAR(150),
  data LONGTEXT,
  is_current TINYINT DEFAULT 1,
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE risks (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  category_id INT NULL,
  probability INT DEFAULT 3,
  impact INT DEFAULT 3,
  score INT DEFAULT 9,
  owner_id INT NULL,
  response_strategy VARCHAR(30),
  response_plan TEXT,
  status VARCHAR(20) DEFAULT 'open',
  due_date DATE NULL,
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE issues (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  priority VARCHAR(20) DEFAULT 'medium',
  owner_id INT NULL,
  status VARCHAR(20) DEFAULT 'open',
  due_date DATE NULL,
  resolution TEXT,
  escalated_to INT NULL,
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE change_requests (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  ref_no VARCHAR(50),
  title VARCHAR(255) NOT NULL,
  change_type VARCHAR(30),
  description TEXT,
  justification TEXT,
  impact_schedule_days INT DEFAULT 0,
  impact_cost DECIMAL(15,2) DEFAULT 0,
  impact_description TEXT,
  status VARCHAR(20) DEFAULT 'draft',
  requested_by INT NULL,
  created_at DATETIME NULL,
  decided_at DATETIME NULL
);

CREATE TABLE budget_lines (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  category VARCHAR(100),
  description VARCHAR(255),
  estimated DECIMAL(15,2) DEFAULT 0,
  approved DECIMAL(15,2) DEFAULT 0,
  fiscal_year INT NULL
);

CREATE TABLE contracts (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  vendor VARCHAR(255),
  contract_no VARCHAR(100),
  title VARCHAR(255),
  value DECIMAL(15,2) DEFAULT 0,
  start_date DATE NULL,
  end_date DATE NULL,
  status VARCHAR(20) DEFAULT 'active',
  external_ref VARCHAR(100)
);

CREATE TABLE costs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  cost_type VARCHAR(20) DEFAULT 'expense',
  amount DECIMAL(15,2) DEFAULT 0,
  cost_date DATE NULL,
  contract_id INT NULL,
  description VARCHAR(255),
  source VARCHAR(30) DEFAULT 'manual',
  external_ref VARCHAR(100),
  created_at DATETIME NULL
);

CREATE TABLE meetings (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NULL,
  title VARCHAR(255) NOT NULL,
  meeting_type VARCHAR(30),
  meeting_date DATETIME NULL,
  location VARCHAR(255),
  agenda TEXT,
  minutes TEXT,
  status VARCHAR(20) DEFAULT 'scheduled',
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE meeting_attendees (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  meeting_id INT NOT NULL,
  user_id INT NOT NULL,
  attended TINYINT DEFAULT 0
);

CREATE TABLE meeting_actions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  meeting_id INT NOT NULL,
  action_type VARCHAR(20) DEFAULT 'action',
  description TEXT,
  owner_id INT NULL,
  due_date DATE NULL,
  status VARCHAR(20) DEFAULT 'open',
  task_id INT NULL
);

CREATE TABLE documents (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NULL,
  entity_type VARCHAR(30),
  entity_id INT NULL,
  category_id INT NULL,
  title VARCHAR(255) NOT NULL,
  confidentiality VARCHAR(20) DEFAULT 'internal',
  current_version INT DEFAULT 1,
  created_by INT NULL,
  created_at DATETIME NULL,
  updated_at DATETIME NULL
);
CREATE INDEX idx_docs_project ON documents(project_id);

CREATE TABLE document_versions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  document_id INT NOT NULL,
  version INT DEFAULT 1,
  file_name VARCHAR(255) NOT NULL,
  original_name VARCHAR(255),
  mime VARCHAR(100),
  size INT DEFAULT 0,
  notes VARCHAR(255),
  uploaded_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE approval_flows (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(30) NOT NULL,
  name VARCHAR(200) NOT NULL,
  unit_id INT NULL,
  category_id INT NULL,
  min_amount DECIMAL(15,2) NULL,
  max_amount DECIMAL(15,2) NULL,
  priority INT DEFAULT 0,
  is_active TINYINT DEFAULT 1
);

CREATE TABLE approval_flow_steps (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  flow_id INT NOT NULL,
  step_order INT DEFAULT 1,
  name VARCHAR(200),
  approver_type VARCHAR(30) NOT NULL,
  approver_ref VARCHAR(60),
  sla_days INT DEFAULT 3
);

CREATE TABLE approvals (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(30) NOT NULL,
  entity_id INT NOT NULL,
  project_id INT NULL,
  flow_id INT NULL,
  title VARCHAR(255),
  status VARCHAR(20) DEFAULT 'pending',
  current_order INT DEFAULT 1,
  submitted_by INT NULL,
  submitted_at DATETIME NULL,
  closed_at DATETIME NULL
);
CREATE INDEX idx_appr_entity ON approvals(entity_type, entity_id);

CREATE TABLE approval_actions (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  approval_id INT NOT NULL,
  step_id INT NULL,
  step_order INT DEFAULT 1,
  step_name VARCHAR(200),
  approver_id INT NULL,
  status VARCHAR(20) DEFAULT 'waiting',
  comment TEXT,
  acted_by INT NULL,
  acted_at DATETIME NULL,
  due_at DATETIME NULL,
  escalated TINYINT DEFAULT 0
);
CREATE INDEX idx_apact_approver ON approval_actions(approver_id, status);

CREATE TABLE reports (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  report_type VARCHAR(30) NOT NULL,
  project_id INT NULL,
  period_type VARCHAR(20),
  period_start DATE NULL,
  period_end DATE NULL,
  title VARCHAR(255),
  achievements TEXT,
  next_period TEXT,
  decisions_required TEXT,
  notes TEXT,
  data LONGTEXT,
  status VARCHAR(20) DEFAULT 'draft',
  is_demo TINYINT DEFAULT 0,
  generated_by INT NULL,
  generated_at DATETIME NULL,
  approved_at DATETIME NULL
);

CREATE TABLE progress_snapshots (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  entity_type VARCHAR(20) NOT NULL,
  entity_id INT NOT NULL,
  snap_date DATE NOT NULL,
  planned DECIMAL(6,2) DEFAULT 0,
  actual DECIMAL(6,2) DEFAULT 0,
  approved DECIMAL(6,2) DEFAULT 0
);
CREATE INDEX idx_snap ON progress_snapshots(entity_type, entity_id, snap_date);

CREATE TABLE project_updates (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  user_id INT NULL,
  health VARCHAR(10),
  status_note TEXT,
  created_at DATETIME NULL
);

CREATE TABLE benefits (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  name VARCHAR(255) NOT NULL,
  kpi VARCHAR(255),
  baseline DECIMAL(15,2) NULL,
  target DECIMAL(15,2) NULL,
  actual DECIMAL(15,2) NULL,
  measure_date DATE NULL,
  status VARCHAR(20) DEFAULT 'planned'
);

CREATE TABLE lessons (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  project_id INT NOT NULL,
  category VARCHAR(100),
  description TEXT,
  recommendation TEXT,
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE integrations (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(200) NOT NULL,
  system_type VARCHAR(30) NOT NULL,
  direction VARCHAR(10) DEFAULT 'both',
  mode VARCHAR(10) DEFAULT 'test',
  status VARCHAR(20) DEFAULT 'not_configured',
  endpoint_url VARCHAR(255),
  auth_type VARCHAR(20) DEFAULT 'none',
  credentials TEXT,
  mapping TEXT,
  notes TEXT,
  last_sync_at DATETIME NULL,
  last_status VARCHAR(20),
  created_at DATETIME NULL
);

CREATE TABLE integration_logs (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  integration_id INT NULL,
  direction VARCHAR(10),
  operation VARCHAR(100),
  records INT DEFAULT 0,
  status VARCHAR(20),
  message TEXT,
  payload TEXT,
  is_test TINYINT DEFAULT 1,
  created_at DATETIME NULL
);
CREATE INDEX idx_intlog ON integration_logs(integration_id, created_at);

CREATE TABLE api_tokens (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  name VARCHAR(150) NOT NULL,
  integration_id INT NULL,
  token_hash VARCHAR(128) NOT NULL,
  token_prefix VARCHAR(12),
  scopes VARCHAR(255),
  is_active TINYINT DEFAULT 1,
  last_used_at DATETIME NULL,
  created_at DATETIME NULL
);

CREATE TABLE compliance_requirements (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  code VARCHAR(20) NOT NULL,
  title VARCHAR(255) NOT NULL,
  description TEXT,
  evidence_needed TEXT,
  evidence_count INT DEFAULT 1,
  owner_id INT NULL,
  status VARCHAR(20) DEFAULT 'not_started',
  notes TEXT,
  updated_at DATETIME NULL
);

CREATE TABLE compliance_evidence (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  requirement_id INT NOT NULL,
  title VARCHAR(255) NOT NULL,
  evidence_type VARCHAR(30) DEFAULT 'file',
  file_name VARCHAR(255),
  original_name VARCHAR(255),
  source_route VARCHAR(255),
  report_id INT NULL,
  notes TEXT,
  is_demo TINYINT DEFAULT 0,
  review_status VARCHAR(20) DEFAULT 'pending',
  reviewed_by INT NULL,
  reviewed_at DATETIME NULL,
  created_by INT NULL,
  created_at DATETIME NULL
);

CREATE TABLE notifications (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NOT NULL,
  type VARCHAR(40),
  title VARCHAR(255),
  body TEXT,
  link VARCHAR(255),
  is_read TINYINT DEFAULT 0,
  dedupe_key VARCHAR(120),
  created_at DATETIME NULL
);
CREATE INDEX idx_notif_user ON notifications(user_id, is_read);

CREATE TABLE audit_log (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  user_id INT NULL,
  action VARCHAR(60) NOT NULL,
  entity_type VARCHAR(40),
  entity_id INT NULL,
  details TEXT,
  ip VARCHAR(45),
  created_at DATETIME NULL
);
CREATE INDEX idx_audit_entity ON audit_log(entity_type, entity_id);

CREATE TABLE login_attempts (
  id INT NOT NULL AUTO_INCREMENT PRIMARY KEY,
  username VARCHAR(100),
  ip VARCHAR(45),
  success TINYINT DEFAULT 0,
  created_at DATETIME NULL
);
