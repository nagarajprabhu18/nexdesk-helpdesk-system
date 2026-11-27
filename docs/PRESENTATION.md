# Five-minute recruiter demonstration

## Walkthrough script

**0:00–0:30 — Problem and goal**
“NexDesk gives an IT team one accountable place to receive, prioritize, assign, and resolve support requests. It separates employee, technician, and administrator capabilities on the server.”

**0:30–1:15 — Employee view**
Sign in as `employee.demo@nexdesk.local`. Show the database-backed overview and the employee's request list. Create a sample software/access ticket with a clear description. Point out generated ticket number and request confirmation.

**1:15–2:15 — Technician view**
Sign out and use `tech.demo@nexdesk.local`. Open an assigned ticket, add a response, and move it through an allowed status. Point out the conversation timestamps, notification, and activity trail. If demonstrating acceptance, use an open unassigned seeded/new ticket.

**2:15–3:15 — Administrator view**
Sign in as `admin.demo@nexdesk.local`. Show ticket filters, change priority or assign a ticket, then inspect People and Categories. Open Reports and export the date range as CSV.

**3:15–4:15 — Engineering decisions**
Show the SQL schema and explain the normalized users/tickets/categories/comments/assignment history/notifications/audit data. Show the shared PDO, CSRF, role checks, escaping, and login rate limiting in the PHP helpers.

**4:15–5:00 — Wrap-up**
Explain the strongest engineering choices, a known limit (no attachments or outbound email), and next steps (SLA support, email, and automated integration coverage).

## Demo setup reminders

- Import demo seed rows from `database/nexdesk.sql` into a local isolated database.
- All demo accounts use `NexDeskDemo2026!`; rotate them after the demonstration and never use them in production.
- Keep the demo on sample information. Do not enter personal or confidential data.
- Have a separate clean DB available to show zero-data empty states.

## Interview questions and short answers

**Why PDO prepared statements?** They bind values separately from SQL, reducing injection risk and keeping database access consistent.

**How is role-based access enforced?** Protected routes call server-side role checks. Ticket detail and mutation code also checks ownership or technician assignment; hiding a link is not treated as authorization.

**How are passwords stored?** `password_hash()` stores adaptive hashes and `password_verify()` checks a login. Plain-text values are never stored.

**Why store assignment history separately?** `tickets.assigned_to` answers who owns work now; `ticket_assignments` captures who assigned whom and when, including prior assignees.

**How do you prevent duplicate technician acceptance?** The update includes `assigned_to IS NULL` and `status='Open'`, then checks affected rows inside a transaction before adding history.

**What does the audit log provide?** It records the actor, event, optional ticket/target, timestamp, source IP, and structured details for operational review.

**How would you make this production-ready?** Add automated tests and migrations, HTTPS and hardened deployment configuration, email delivery, SLA policies, attachment scanning if attachments are needed, observability, backups, and a security review.

**How does Python fit in?** It consumes administrator-exported CSV rather than running inside the PHP request path or needing production database credentials.
