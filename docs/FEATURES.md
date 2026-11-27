# Feature notes

## Role behavior

- **Administrator:** sees all ticket aggregates; manages people, roles, activation, categories, assignments, priorities, reports, and the activity log.
- **Employee:** creates an account or signs in; views and comments on only their own tickets; can reopen a resolved request. Closed tickets cannot be reopened in this version.
- **Technician:** sees assigned tickets and the open unassigned queue; may atomically accept an unassigned ticket; can move assigned work through In Progress, Pending, and Resolved.

## Ticket lifecycle

`Open → Assigned → In Progress → Pending → In Progress → Resolved → Closed`

Admins can correct status for operational purposes. A technician may accept an open/unassigned ticket directly into In Progress and must add a resolution note before resolving assigned work. An employee may reopen a Resolved ticket to Open. Each ticket stores its current assignee; `ticket_assignments` preserves assignment changes.

## Data-backed indicators

Dashboard counts, status and priority distributions, trends, recent tickets, average resolution time, report summaries, and technician workload are queried from MySQL. A clean database displays zeros and empty states. Seed values in the SQL file are sample demonstration records.

## Deliberate scope limits

- No file attachment workflow, outbound email, SLA timer, or public API.
- Reports provide date-filtered totals, daily volume, technician workload, and a CSV export. Python reads that exported CSV; it does not connect to production MySQL.
- Login throttling is keyed by a digest of remote IP and normalized email; old attempt rows can be pruned periodically.
- CDN assets require internet unless copied to local static assets.
