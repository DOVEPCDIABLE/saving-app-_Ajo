Overview
A modular savings web app built with PHP 8.1 and MySQL. Users have one Primary Account (with a Monnify virtual account number or admin‑assigned account number) and can create multiple Subsidiary Savings Accounts ("pots"). Weekly contributions are auto‑debited from the Primary Account on an admin‑configured weekday. Users can pay forward for multiple weeks at any time. Each savings account has a fixed duration (e.g., 12, 24, 52 weeks) with weekly contributions until maturity. Registration requires a one‑time fee collected via Flutterwave or marked as manual by admin. Defaults are tracked when weekly payments are missed.
This document is the authoritative engineering plan from inception to launch: requirements, architecture, security, data model, API, UI/UX, integrations, operations, QA, and rollout.

1) Goals & Non‑Goals
Goals
Simple, reliable weekly savings workflows for Nigerian users.


Multi‑pot savings per user; contributions routed from Primary Account.


Support for Monnify virtual accounts, Flutterwave registration fee, and manual admin actions.


Robust default tracking, pay‑forward support, and maturity logic.


Modular PHP architecture with a shared functions.php utility library.


Blue minimal UI with rounded corners and readable fonts.


Email notifications; extensible notifications bus.


Non‑Goals (v1)
Loans/credit scoring.


Multi‑currency beyond NGN.


Mobile apps (web‑first, responsive).



2) User Roles & High‑Level Stories
Roles
End User: Registers, pays fee, funds Primary Account, creates/edits pots, views schedules, pays weekly / pays forward, withdraws at maturity.


Admin: KYC review, assigns or edits account numbers, sets global weekly debit day, overrides schedules, records manual payments, marks defaults/waivers, refunds, exports data, configures fees.


Auditor (read‑only): Views ledgers, audit logs, and reports.


Key Stories
As a user, I can register, verify email, pay a one‑time fee (Flutterwave or manual), and get a Primary Account number.


As a user, I can create a savings pot (target weeks, weekly amount, start date) and see my weekly calendar.


As a user, I can pay forward for N upcoming weeks.


As a user, I get notified on: registration success, upcoming debit, successful weekly debit, default, nearing maturity, maturity.


As an admin, I can configure: global debit weekday, registration fee mode (auto/manual), Flutterwave & Monnify keys, and operational flags (maintenance mode).


As an admin, I can assign or edit Primary Account numbers (Monnify virtual accounts, or manual number), initiate reconciliations, and resolve disputes.


As an auditor, I can export CSV/Excel reports and see immutable audit logs.



3) Functional Requirements
Registration & KYC: Email verification and basic KYC (BVN/NIN optional in v1; document upload later).


Primary Account: Generated via Monnify virtual accounts (preferred) or set manually by admin; balance tracked locally via ledger entries + settlement records.


Savings Pot: Name, weekly_amount, duration_weeks, start_date, status (active, matured, closed), next_due_week.


Weekly Debits: Cron process runs on configured weekday to collect weekly amounts for all active pots from Primary Account balance.


Pay‑Forward: User selects 1..N future weeks to pay; system creates ledger entries and advances next_due_week accordingly.


Default Handling: If no payment on a due week by end of day, mark default; allow later catch‑up without penalty in v1.


Maturity: When contribution_count == duration_weeks, pot status → matured; enable withdrawal request.


Fees: One‑time registration fee; future extensibility for per‑transaction fees.


Notifications: Email (SMTP provider), templated with variables; queueable.


Admin Portal: Users, Pots, Ledgers, Reconciliation, Config, Audit Log, Exports.



4) Non‑Functional Requirements
Availability: 99.5% monthly (v1). Graceful maintenance mode.


Performance: Typical page < 600ms TTFB at 200 RPS peak (scale via PHP‑FPM workers + caching).


Security: OWASP Top 10, prepared statements, CSRF tokens, strict input validation, role‑based auth (RBAC), 2FA (optional v1.1).


Compliance: NDPR, PCI‑DSS (via Flutterwave/Monnify hosted flows; do not store card/PIN). Logging of consent and privacy policy acceptance.


Observability: Structured logs (JSON), metrics (Prometheus or simpler in v1), error tracking (Sentry-compatible).



5) System Architecture
Stack: PHP 8.1 (FPM) + Nginx (or Apache), MySQL 8.x, Redis (sessions/queues), Composer for deps.
Service Modules
App Core (routing, controllers, middleware)


Auth (sessions, JWT for APIs)


Users & KYC


Accounts (Primary account mgmt)


Savings (pots, schedules)


Billing (registration fee, fees config)


Payments (Integrations: MonnifyAdapter, FlutterwaveAdapter)


Reconciliation (webhooks + backfills)


Ledger (double‑entry)


Notifications (email)


Admin (RBAC, audit)


Jobs (cron/queue workers)


Suggested Folder Structure
/includes
/images
/uploads
functions.php (shared helpers/utilities)
Admin_dashboard.php
user_dashboard.php

functions.php Outline
env($key, $default=null)


db() returns PDO


csrf_token(), verify_csrf()


sanitize($input)


auth_user()


has_role($role)


money_ngn(int $kobo): string


now(), today(), start_of_week() wrappers


logger($level, $message, $context=[])


queue_job($name, $payload) (Redis list)


send_email($to, $template, $vars) (queues a job)


monnify() and flutterwave() clients (thin wrappers)


double_entry($tx) to write balanced ledger records



6) Data Model (MySQL)
users
id (PK), email (unique), password_hash, full_name, phone, bvn (nullable), nin (nullable), email_verified_at, status, created_at, updated_at


user_profiles (optional)
user_id (FK), address, state, lga, dob


primary_accounts
id (PK), user_id (FK), provider (enum: monnify, manual), account_number, bank_name, account_reference, status, created_at


savings_pots
id (PK), user_id (FK), name, weekly_amount_kobo, duration_weeks, start_date, contributed_weeks, status (active|matured|closed|paused), next_due_date


pot_contributions
id, pot_id (FK), week_no, due_date, amount_kobo, paid_at (nullable), source (cron|manual|pay_forward), status (paid|defaulted|pending), reference


ledger_entries (double‑entry)
id, user_id, pot_id (nullable), account_code (e.g., CASH, USER_BAL, POT_HOLD), dr_kobo, cr_kobo, memo, ext_ref, created_at


transactions
id, user_id, type (registration_fee|weekly_contribution|pay_forward|withdrawal|refund|funding), amount_kobo, status (pending|success|failed), provider (flutterwave|monnify|manual), provider_ref, created_at


webhooks
id, provider, event_type, payload_json, processed_at, status, created_at


defaults
id, pot_id, week_no, defaulted_on, resolved_on (nullable), resolution_note


withdrawals
id, pot_id, user_id, amount_kobo, requested_at, approved_at (nullable), paid_at (nullable), status (requested|approved|paid|rejected)


settings
key (PK), value


audit_logs
id, actor_user_id, action, entity_type, entity_id, before_json, after_json, ip, ua, created_at


emails
id, to_email, template, vars_json, sent_at (nullable), status (queued|sent|failed), attempts


sessions (if DB sessions; else Redis)
Indexes & Constraints
Unique: users.email, primary_accounts.account_reference


Foreign keys with ON DELETE CASCADE where appropriate


Composite index on pot_contributions (pot_id, week_no)



7) Double‑Entry Ledger (Simplified)
Accounts
CASH (settled bank funds)


USER_BAL:<user> (liability to user)


POT_HOLD:<pot> (liability earmarked for pot maturity)


Examples
Funding Primary Account (Monnify settlement): Dr CASH, Cr USER_BAL


Weekly Contribution to Pot: Dr USER_BAL, Cr POT_HOLD


Withdrawal at Maturity: Dr POT_HOLD, Cr USER_BAL; then payout Dr USER_BAL, Cr CASH (or provider‐specific clearing)



8) Payment Integrations
Monnify (Virtual Accounts & Webhooks)
Create virtual account per user on registration or post‑KYC.


Listen to payment.received webhook → verify signature → map to user via account_reference → post Funding transaction → ledger Dr CASH / Cr USER_BAL.


Reconciliation job to pull settlements for missed webhooks.


Flutterwave (Registration Fee & Optional Payments)
Use hosted payment checkout for one‑time fee.


On callback/webhook, verify signature & status → mark registration fee paid → unlock app.


Manual Overrides
Admin can mark a transaction as paid/failed and attach proof.


Security
IP whitelisting (if supported), HMAC verification, idempotency keys, strict timeouts/retries.



9) Contribution Scheduling & Cron Jobs
Global Setting: debit_weekday (0=Sun..6=Sat) set by Admin. Cron runs daily; only processes when today.weekday == debit_weekday.
Cron: ProcessWeeklyDebits
For each active pot where next_due_date <= today and contributed_weeks < duration_weeks:


Check USER_BAL balance >= weekly_amount; if yes → create pot_contributions row (paid), ledger Dr USER_BAL / Cr POT_HOLD, increment contributed_weeks, set next due, send email.


If insufficient funds → mark pot_contributions (pending) now; if still unpaid by 23:59 → set status defaulted and create defaults record.


Pay‑Forward Flow (user initiated)
User selects n_weeks → pre‑compute next N due dates → for each week create pot_contributions paid rows now; ledger Dr USER_BAL / Cr POT_HOLD in a single batched transaction; bump contributed_weeks accordingly.


Backfill/Repair Job
Detect gaps/mismatches between ledger and contributions; auto‑fix or alert.



10) APIs (JSON over HTTPS)
All routes CSRF‑protected (for web) and JWT‑protected (for API). Rate limit: 60 rpm/user.
Auth
POST /api/auth/register {email, password, full_name, phone} → creates user, sends verification email.


POST /api/auth/login → {token}


POST /api/auth/verify-email


Profile & Primary Account
GET /api/me


POST /api/primary-account {provider} → creates Monnify virtual account or opens manual assignment ticket.


GET /api/balance → USER_BAL computed from ledger.


Registration Fee
POST /api/fees/checkout → Flutterwave link


POST /api/fees/manual/mark-paid (admin)


Savings Pots
POST /api/pots {name, weekly_amount_kobo, duration_weeks, start_date}


GET /api/pots


GET /api/pots/{id}


POST /api/pots/{id}/pay-forward {weeks}


POST /api/pots/{id}/withdraw (after maturity)


POST /api/pots/{id}/pause|resume|close (admin/user rules)


Contributions & Defaults
GET /api/pots/{id}/contributions


GET /api/defaults?user_id=...


Payments Webhooks
POST /webhooks/monnify


POST /webhooks/flutterwave


Admin
GET /api/admin/users


POST /api/admin/users/{id}/assign-account-number {account_number, bank_name}


POST /api/admin/settings {key, value}


GET /api/admin/reports (filters)


Error Model
{ "error": { "code": "VALIDATION_ERROR", "message": "...", "fields": {"email": "invalid"} } }


11) UI/UX & Design System
Design Language: Minimal, blue theme, rounded corners, plenty of whitespace.
Fonts: Inter or Poppins for readability; scale 14–18px base, 24–32px headings.
Color Tokens
Primary: #2563EB (Blue‑600), Hover #1D4ED8, Light #EFF6FF.


Accent: #0EA5E9 (Sky‑500). Success: #10B981, Warning: #F59E0B, Danger: #EF4444.


Text: #111827, Muted: #6B7280, Border: #E5E7EB, Surface: #FFFFFF.


Components
App Shell: top nav (balance, notifications), sidebar (Dashboard, Pots, Transactions, Defaults, Settings), content area.


Cards with rounded‑lg, soft shadows; buttons with border-radius: 12px.


Tables with sticky header, empty states, pagination.


Forms with inline validation.


Key Screens
Onboarding & Registration Fee


Dashboard (balance, next due dates, alerts)


Create Pot (wizard)


Pot Detail (timeline, contributions, pay‑forward CTA)


Transactions & Ledger


Defaults Center (resolve flow)


Admin: Users, Pots, Reconciliation, Settings (debit weekday), Webhook monitor, Audit Log


Email Templates
Verify Email


Registration Fee Paid


Upcoming Debit (T‑1)


Debit Success


Debit Failed / Default Notice


Pot Nearing Maturity (T‑7)


Maturity & Withdrawal



12) Security & Privacy
Passwords: Argon2id. Sessions: HttpOnly, Secure, SameSite=Lax.


CSRF protection on POST/PUT/DELETE.


Input validation (server + client); output escaping.


RBAC: user, admin, auditor.


Audit every admin change.


Do not store PANs/PINs; rely on providers.


Secrets in .env, rotated quarterly; limit to least privilege.


Rate limiting + IP throttling on auth and webhooks.


Backups encrypted at rest; 35‑day retention.



13) Monitoring & Ops
Structured logs with request_id.


Healthcheck /health.


Cron supervision (systemd timers or Laravel‑style scheduler equivalent) with alerting on failures.


Webhook dead‑letter queue; retry with exponential backoff.


Nightly reconciliation report emailed to ops.



14) Deployment
Environments: dev → staging → prod
Infra
Nginx + PHP‑FPM, MySQL 8.x (managed if possible), Redis for cache/queue, SMTP provider (e.g., SendGrid, Mailgun), object storage for exports (optional).


CI/CD
GitHub Actions (build, unit tests, static analysis: PHPStan/Psalm), run migrations, smoke tests, deploy via SSH or Docker.


Config
.env: app_key, db creds, redis, smtp, monnify keys (base64), flutterwave keys, DEBIT_WEEKDAY.



15) Migrations (Example SQL Snippets)
CREATE TABLE users (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  email VARCHAR(191) NOT NULL UNIQUE,
  password_hash VARCHAR(255) NOT NULL,
  full_name VARCHAR(191) NOT NULL,
  phone VARCHAR(32) NOT NULL,
  email_verified_at DATETIME NULL,
  status ENUM('pending','active','suspended') DEFAULT 'pending',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);

CREATE TABLE primary_accounts (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT NOT NULL,
  provider ENUM('monnify','manual') NOT NULL,
  account_number VARCHAR(20) NOT NULL,
  bank_name VARCHAR(100) NOT NULL,
  account_reference VARCHAR(64) NOT NULL,
  status ENUM('active','inactive') DEFAULT 'active',
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE savings_pots (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT NOT NULL,
  name VARCHAR(191) NOT NULL,
  weekly_amount_kobo BIGINT NOT NULL,
  duration_weeks INT NOT NULL,
  start_date DATE NOT NULL,
  contributed_weeks INT NOT NULL DEFAULT 0,
  status ENUM('active','matured','closed','paused') DEFAULT 'active',
  next_due_date DATE NOT NULL,
  FOREIGN KEY (user_id) REFERENCES users(id)
);

CREATE TABLE pot_contributions (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  pot_id BIGINT NOT NULL,
  week_no INT NOT NULL,
  due_date DATE NOT NULL,
  amount_kobo BIGINT NOT NULL,
  paid_at DATETIME NULL,
  source ENUM('cron','manual','pay_forward') NOT NULL,
  status ENUM('paid','defaulted','pending') NOT NULL,
  reference VARCHAR(64) NULL,
  FOREIGN KEY (pot_id) REFERENCES savings_pots(id),
  UNIQUE KEY pot_week (pot_id, week_no)
);

CREATE TABLE ledger_entries (
  id BIGINT PRIMARY KEY AUTO_INCREMENT,
  user_id BIGINT NOT NULL,
  pot_id BIGINT NULL,
  account_code VARCHAR(64) NOT NULL,
  dr_kobo BIGINT NOT NULL DEFAULT 0,
  cr_kobo BIGINT NOT NULL DEFAULT 0,
  memo VARCHAR(255) NULL,
  ext_ref VARCHAR(64) NULL,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX (user_id), INDEX (pot_id)
);


16) Core Algorithms (Pseudo‑Code)
Compute Next Due Date
function next_due_date(start_date, contributed_weeks, debit_weekday) {
  let next = start_date + (contributed_weeks * 7 days)
  if weekday(next) != debit_weekday:
      next = next + days_until(debit_weekday)
  return next
}

Weekly Cron
for pot in active_pots where pot.next_due_date <= today:
  if user_balance(pot.user_id) >= pot.weekly_amount:
     pay_contribution(pot, source='cron')
  else:
     ensure_pending_contribution(pot)

at 23:59:
  mark_unpaid_as_defaulted(today)

Pay Forward
for i in 1..n_weeks:
  date = compute_due_date(pot, i from current)
  pay_contribution(pot, source='pay_forward', due_date=date)


17) Admin Workflows
Assign Account Number: Search user → edit Primary Account → set provider, account_number, bank.


Change Debit Weekday: Settings → select weekday → save → cron uses new value next cycle.


Manual Payment: Create transaction with proof → ledger entries → link to pot week.


Resolve Default: When user pays later, mark default as resolved (auto when contribution paid).


Withdrawal Approval: Review pot maturity → approve → trigger payout (manual v1).


Exports: Users, pots, contributions, defaults, transactions, ledger.



18) Notifications Matrix
Event
Email
Registration
Welcome + verify
Fee Paid
Access unlocked
T‑1 Due
Reminder
Success
Receipt
Default
Missed payment notice
Near Maturity
Heads‑up
Maturity
Withdrawal instructions


19) QA Plan
Testing Levels
Unit: services, ledger, date math


Integration: webhooks, cron, pay‑forward


E2E: user flows (register → fee → pot → weekly debit → maturity → withdrawal)


Key Test Cases
Create pot with start_date not matching debit weekday (alignment)


Insufficient balance → pending → default after cut‑off


Pay forward overlapping cron week


Maturity exactly at duration_weeks


Reconciliation replays idempotently


Admin manual overrides and audit logging



20) Launch Readiness Checklist
✓ Security review (CSRF, SQLi, XSS, rate limiting)


✓ Webhooks live with HMAC verification and retries


✓ Cron monitored and alerting wired


✓ Backups tested (restore drill)


✓ Privacy policy & ToS published (NDPR)


✓ Incident response runbook


✓ Support email and FAQs



21) Post‑Launch Metrics & KPIs
Registrations/day, KYC pass rate


Registration fee conversion rate


Active pots per user


Successful weekly debit rate (% on time)


Default rate per cohort


Average weeks paid forward


Maturity completion rate; withdrawal TAT


Support tickets/week; webhook failure rate



22) Delivery Plan & Timeline (Aggressive, 6 Weeks)
Wk 1: Requirements freeze, DB schema, auth, settings, email verification, UI shell


Wk 2: Primary Account module, Monnify adapter (sandbox), ledger core


Wk 3: Savings pots, cron engine, pay‑forward, defaults


Wk 4: Flutterwave fee flow, admin portal, notifications


Wk 5: Reconciliation, exports, audit log, security hardening


Wk 6: QA, perf pass, docs, launch



23) Sample functions.php Snippets (Illustrative)
<?php
function db(): PDO {
  static $pdo; if ($pdo) return $pdo;
  $pdo = new PDO(getenv('DB_DSN'), getenv('DB_USER'), getenv('DB_PASS'), [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
  ]);
  return $pdo;
}

function money_ngn(int $kobo): string { return '₦' . number_format($kobo/100, 2); }

function user_balance(int $userId): int {
  $stmt = db()->prepare("SELECT COALESCE(SUM(dr_kobo - cr_kobo),0) AS bal FROM ledger_entries WHERE user_id = :uid AND account_code IN ('USER_BAL')");
  $stmt->execute([':uid' => $userId]);
  return (int) $stmt->fetchColumn();
}

function verify_webhook(string $payload, string $sig, string $secret): bool {
  return hash_equals($sig, hash_hmac('sha256', $payload, $secret));
}


24) Open Items (v1.1+)
SMS & WhatsApp notifications


2FA & device trust


Automated payouts (Monnify/Flutterwave transfers)


Penalties/bonuses on defaults


Teams/Groups savings



25) Risks & Mitigations
Webhook loss → Dead‑letter queue + daily reconciliation.


Date misalignment → Central date helpers + regression tests.


Ledger drift → Idempotency keys, periodic trial balance checks.


Provider downtime → Manual overrides + comms template.



26) Glossary
Primary Account: Wallet funded via bank transfer (Monnify VA) holding user balance.


Pot: A savings goal with weekly contributions and fixed duration.


Default: A missed weekly payment recorded at cut‑off.


Pay‑Forward: Paying for upcoming weeks in advance.



This document is the single source of truth for v1.


/savings_app
|
|-- /admin
| |-- index.php # Admin Dashboard
| |-- users.php # Manage Users (View, Edit, KYC)
| |-- pending_payments.php # NEW: Review & Approve Manual Registration Fee Payments
| |-- pots.php # Manage Savings Pots
| |-- transactions.php # View All Transactions, Mark Manual Payments
| |-- defaults.php # Manage Defaults and Waivers
| |-- withdrawals.php # Approve/Reject Withdrawal Requests
| |-- reconciliation.php # Reconciliation Tools & Reports
| |-- settings.php # Global App Settings (Debit Day, Fees, Keys)
| |-- audit_log.php # View Audit Logs
| |-- reports.php # Generate & Export Reports
| |-- login.php # Admin Login Page
|
|-- /assets
| |-- /images
| | |-- logo.png
| | |-- favicon.ico
|
|-- /cron
| |-- process_weekly_debits.php # Cron job for weekly collections
| |-- process_notifications.php # Cron job to send queued notifications
| |-- process_reconciliation.php# Cron job for nightly reconciliation
|
|-- /includes
| |-- /core
| | |-- bootstrap.php # Loads config, functions, session, etc.
| |-- /lib # Third-party libraries (if not using Composer)
| |-- /templates
| | |-- header.php # Contains <head>, opening <body>, nav, and in-page <style> block
| | |-- footer.php # Contains closing tags and in-page <script> blocks
| | |-- sidebar_user.php
| | |-- sidebar_admin.php
| | |-- /emails
| | | |-- welcome.tpl
| | | |-- debit_success.tpl
| | | |-- default_notice.tpl
| |-- config.php # Loads .env, defines constants
| |-- functions.php # CENTRAL APP LOGIC (DB, Auth, Savings, Payments, etc.)
| |-- db.php # Database connection setup (PDO)
| |-- auth.php # User authentication and role checks
| |-- webhooks.php # Standalone webhook receiver script (e.g., /includes/webhooks.php?provider=monnify)
|
|-- /uploads
| |-- /kyc # For user-uploaded KYC documents
| |-- /proofs # NEW: For user-uploaded payment proofs
|
|-- /user
| |-- dashboard.php # User Dashboard
| |-- pots.php # View/Manage savings pots
| |-- pot_details.php # Detailed view of a single pot
| |-- create_pot.php # Form to create a new pot
| |-- pay_forward.php # Pay forward for a specific pot
| |-- transactions.php # User's transaction history
| |-- defaults.php # View personal defaults
| |-- settings.php # User profile settings
|
|-- index.php # Landing page or redirects to login/dashboard
|-- login.php # User Login & handles login form submission
|-- register.php # User Registration & handles registration form submission
|-- payment_method.php # NEW: User chooses payment method (Flutterwave/Manual) and uploads proof
|-- logout.php # Logout script
|-- verify_email.php # Handles email verification links
|
|-- .env.example # Example environment variables
|-- .gitignore # Git ignore file
|-- composer.json # For PHP dependencies (e.g., mailer, dotenv)
|-- README.md # Project documentation
