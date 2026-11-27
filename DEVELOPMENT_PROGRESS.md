# NexDesk Development Progress

## Architecture and implementation plan

NexDesk is a small server-rendered PHP 8 application. Browser requests are handled by focused PHP pages; shared includes provide PDO access, sessions, authorization, CSRF protection, escaping, navigation, and activity logging. MySQL stores users, ticket records, assignment history, comments, notifications, categories, and audit events. Bootstrap 5 and Bootstrap Icons provide responsive layout primitives; the custom stylesheet supplies the product visual system. Chart.js renders dashboard charts from database aggregates.

### Route map

- `/login.php`, `/register.php`, `/logout.php`: authentication; public registration creates employee accounts only.
- `/dashboard.php`: role-aware database-backed summary.
- `/tickets/index.php`, `/tickets/new.php`, `/tickets/view.php?id=…`: list/search, create, conversation and status workflow.
- `/actions/ticket.php`: CSRF-protected ticket, assignment, status, and comment mutations.
- `/admin/users.php`, `/admin/categories.php`: administrator-only account and category management.
- `/reports/index.php`, `/reports/export.php`: administrator reports and CSV download.
- `/profile.php`: current user's profile and password update.

### Delivery sequence

1. Establish schema, shared security helpers, and role-aware authentication.
2. Build responsive shell and database-backed dashboards.
3. Add ticket lifecycle, assignment history, comments, notifications, and audit events.
4. Add user/category administration and CSV reporting.
5. Document setup, demo accounts, architecture, ER model, walkthrough, and manual verification checklist.
6. Run syntax/schema-level checks available in this environment and fix findings.

## Status

- [x] Workspace inspected; no existing application files were present.
- [x] Schema and explicitly labeled demonstration seed data.
- [x] Authentication and shared security controls (including persistent login throttling).
- [x] Responsive role-aware UI and database-backed dashboards/charts.
- [x] Ticket workflow, assignment history, conversation, notifications, and audit events.
- [x] Admin tools, reports/CSV, Python CSV summary, and recruiter documentation/screenshots.
- [x] PHP/Python syntax checks and local MySQL-backed HTTP workflow verification.

## Decisions and limits

- Configuration is read from environment variables; no production credentials are stored in source.
- Registration is employee-only. Administrators create staff accounts and choose their roles.
- Sample users are optional demonstration seed data and must be replaced for real use.
- File attachments are not part of the first release, so upload risk and storage are avoided.
- Python analytics is an optional offline CSV consumer, not a runtime dependency.
- Verification in this workspace used PHP 8.4.16, MariaDB 11.8, and a local Chromium preview. The code targets MySQL 8+; repeat the manual checklist on the final deployment stack.
- End-to-end HTTP checks passed all role logins, employee registration, profile/password changes, ticket create/comment/accept/resolve-with-note/reopen/reassign, user/category administration, reports/CSV, forbidden admin access, CSRF rejection, invalid date rejection, persistent rate limiting, logout, and deactivation-based session revocation.
- PHP request testing found the mbstring extension was absent in this runtime, so form length checks use a Unicode-aware core-PHP fallback when the extension is unavailable.
- Captured role dashboards are in docs/screenshots/ and use only local demo/sample records.
