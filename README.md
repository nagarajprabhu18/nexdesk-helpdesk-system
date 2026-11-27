# NexDesk

NexDesk is a responsive IT service desk for employees, technicians, and administrators. It provides ticket intake, assignment, progress updates, audit history, notifications, team controls, and operational reporting using server-rendered PHP and MySQL.

## Project overview

**Problem:** support requests spread across email and chat are hard to prioritize, assign, and track. **Objective:** give employees a clear request path and give IT teams one accountable queue with a searchable history.

**Stack:** PHP 8.1+, MySQL 8+, PDO, HTML, CSS, Bootstrap 5, vanilla JavaScript, Bootstrap Icons, Chart.js, and optional Python 3 CSV analysis.

**Key implementation choices:** narrow role permissions are enforced in PHP for every protected page and mutation; PDO prepared statements carry all values; CSRF tokens protect state-changing forms; HTML output is escaped; passwords are hashed; and activity changes are logged. Public registration creates employee accounts only. Administrators provision staff accounts.

**Challenges addressed:** normalized ticket, user, assignment-history, and communication records; safe role-aware ticket access; consistent ticket numbering; and useful reports derived from persisted records. No attachment workflow is included in this version. Mail delivery and external identity providers are also outside scope.

**Future enhancements:** email delivery, SLA policies and escalation, attachment scanning/storage, configurable business hours, API tokens, richer technician metrics, and integration tests using disposable MySQL.

## Requirements

- Apache with PHP 8.1+ and `pdo_mysql` enabled (XAMPP is suitable).
- MySQL 8.0+.
- Python 3.9+ only if using `python/analyze_report.py`.
- Browser internet access for Bootstrap, Bootstrap Icons, Google Fonts, and Chart.js CDN assets. Download/vendor these assets locally for offline deployment.

## Installation

1. Copy this folder under the Apache document root (for XAMPP, `htdocs/nexdesk`). Enable Apache `mod_rewrite`/`.htaccess` overrides if desired; access controls in `.htaccess` protect SQL, configuration, and source folders.
2. Create an empty MySQL database and restricted app user:

   ```sql
   CREATE DATABASE nexdesk CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
   CREATE USER 'nexdesk_app'@'localhost' IDENTIFIED BY 'use-a-private-strong-password';
   GRANT SELECT, INSERT, UPDATE, DELETE ON nexdesk.* TO 'nexdesk_app'@'localhost';
   FLUSH PRIVILEGES;
   ```

   If your MySQL host differs from `localhost`, update the account host accordingly. Use a separate migration/admin account to import the schema.
3. Import `database/nexdesk.sql` with phpMyAdmin or `mysql -u root -p nexdesk < database/nexdesk.sql`. The SQL file includes optional demo rows. Skip the seed `INSERT` statements for a clean install, or import the provided set for a recruiter walkthrough.
4. Copy `.env.example` to `.env` and set `NEXDESK_DB_HOST`, `NEXDESK_DB_PORT`, `NEXDESK_DB_NAME`, `NEXDESK_DB_USER`, and `NEXDESK_DB_PASSWORD`. `.env` is ignored by Git and blocked by the included Apache rules. In production, use server environment variables and keep secrets outside the document root.
5. Open `http://localhost/nexdesk/`. For another folder name, no application URL setting is needed; links use the current script path.

For a clean install without sample rows, configure the database first, then run php bin/create_admin.php from a terminal. It creates the first administrator only when no administrator exists, stores a password hash, and prompts for credentials. Sign in and add categories before employees start submitting tickets. For the recruiter demo, use the included sample administrator and change its password after sign-in.

For a built-in PHP server during local development, from the project directory:

```sh
php -S 127.0.0.1:8080
```

Then open `http://127.0.0.1:8080/`. Apache-specific `.htaccess` rules do not apply to PHP's built-in server; do not use that server on a public network.

## Demo accounts

The SQL file labels its seed records as optional local demonstration data. All four accounts use **`NexDeskDemo2026!`**:

| Role | Email |
| --- | --- |
| Administrator | `admin.demo@nexdesk.local` |
| Technician | `tech.demo@nexdesk.local` |
| Technician | `tech2.demo@nexdesk.local` |
| Employee | `employee.demo@nexdesk.local` |

Change or remove these sample accounts before using the app with real users. Never reuse this password. These are seeded sample records, not live business data.

## Features

- Employee registration, login, profile, password update, request creation, personal ticket tracking, conversations, and eligible resolved-ticket reopening.
- Technician assigned/unassigned queues, atomic acceptance of unassigned work, status changes, conversation, and completed work history.
- Administrator dashboard, user/role/activation management, ticket assignment and priority control, category management, audit log, date-filtered reports, and CSV download.
- Ticket search by number/title, status, priority, category, assignee (administrator), date range, and pagination.
- Database-backed statistics and charts, empty states, responsive layouts, and in-app notifications.
- Optional offline analysis of CSV exports with `python3 python/analyze_report.py <export.csv>`.

## Architecture

```mermaid
flowchart LR
  B[Browser: Bootstrap + vanilla JS] -->|HTTP pages and forms| P[PHP 8 pages]
  P --> S[Shared includes: auth, CSRF, validation, layout]
  S -->|PDO prepared statements| D[(MySQL 8)]
  D --> U[Users, roles, login attempts]
  D --> T[Tickets, categories, assignments]
  D --> C[Comments, notifications, audit log]
  P -->|CSV download| R[Administrator reports]
  R -->|Optional exported CSV| PY[Python analytics]
```

### Database ER diagram

```mermaid
erDiagram
  USERS ||--o{ TICKETS : creates
  USERS o|--o{ TICKETS : assigned_to
  CATEGORIES ||--o{ TICKETS : classifies
  TICKETS ||--o{ TICKET_ASSIGNMENTS : history
  USERS ||--o{ TICKET_ASSIGNMENTS : technician
  USERS ||--o{ TICKET_ASSIGNMENTS : assigns
  TICKETS ||--o{ COMMENTS : has
  USERS ||--o{ COMMENTS : writes
  USERS ||--o{ NOTIFICATIONS : receives
  TICKETS o|--o{ NOTIFICATIONS : references
  USERS o|--o{ ACTIVITY_LOGS : performs
  TICKETS o|--o{ ACTIVITY_LOGS : records
```

`login_attempts` is keyed by an IP/email digest and is separate from user identities. `activity_logs` retains events even if an account is later removed from normal use; actor and ticket links become null on deletion. User deletion is intentionally not offered in the UI to preserve ticket history.

## Route and permission map

| Page/action | Access |
| --- | --- |
| `login.php`, `register.php` | Public; registration creates employee only |
| `dashboard.php`, `profile.php`, `notifications.php` | Signed-in users; dashboard scope is role-filtered |
| `tickets/index.php`, `tickets/view.php` | Employees: own tickets; technicians: assigned or open unassigned tickets; admins: all |
| `tickets/new.php` | Signed-in users |
| `actions/ticket.php` | Signed-in, CSRF-checked; action-specific role and ownership checks |
| `admin/users.php`, `admin/categories.php`, `admin/activity.php` | Administrator only |
| `reports/index.php`, `reports/export.php` | Administrator only |

## Verification and deployment notes

Follow [the manual verification checklist](docs/TESTING.md). In this workspace, every PHP file passed `php -l`; the Python helper compiled and processed a sample CSV. A temporary MariaDB 11.8 database and local PHP/Chromium preview passed an HTTP smoke workflow covering all three logins, registration, profile and password changes, ticket creation/comment/acceptance/resolution note/reopen/reassignment, user and category administration, CSV export, authorization denial, CSRF rejection, invalid report dates, rate limiting, logout, and session revocation after deactivation. Repeat the broader checklist on the final MySQL 8/Apache deployment using a non-production database.

For a production deployment, require HTTPS, use a least-privilege DB account, keep `.env` outside the web root, use a trusted mail/identity setup if added, rotate demo credentials, configure backups, and review Apache/PHP error logging. The current app does not implement email notifications, attachments, or automated test infrastructure.

## Dashboard screenshots

Captured from the running app with local demonstration records:

| Role | Screenshot |
| --- | --- |
| Administrator | [Admin dashboard](docs/screenshots/admin-dashboard.png) |
| Technician | [Technician dashboard](docs/screenshots/technician-dashboard.png) |
| Employee | [Employee dashboard](docs/screenshots/employee-dashboard.png) |

## Recruiter walkthrough

See [the five-minute demonstration script and interview prompts](docs/PRESENTATION.md) and [feature notes](docs/FEATURES.md). Capture current UI screenshots after importing seed data and signing in as each role; screenshots should use demo data only and must not include private credentials.
