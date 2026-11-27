# Manual verification checklist

Use an isolated database containing the demonstration seed rows. Record the browser, PHP version, MySQL version, and any defects observed. This checklist is a guide; a checked box means a person performed the step.

## Authentication and security

- [ ] Register an employee; verify the new account receives employee access.
- [ ] Reject malformed email, short password, duplicate email, and invalid login.
- [ ] Confirm password values never appear in the database except as password hashes.
- [ ] Submit eight invalid logins for one IP/email bucket; confirm rate limiting and eventual expiry after 15 minutes.
- [ ] Sign out, then try opening a protected page; confirm redirect to login.
- [ ] Open a technician/admin page as an employee; confirm 403 response.
- [ ] Submit a form with a missing/invalid CSRF token; confirm it is rejected.
- [ ] Enter HTML/script-like content in a ticket/comment; confirm it is displayed as text.

## Employee workflow

- [ ] Create a ticket with a valid category and confirm a unique `NX-` ticket number.
- [ ] Reject too-short title/description and invalid category/priority values.
- [ ] Confirm employee sees their own tickets and cannot access another employee's ticket by ID.
- [ ] Add a comment; confirm it appears in order and notifies the assigned technician.
- [ ] Reopen a resolved ticket; confirm status returns to Open.
- [ ] Confirm closed tickets do not offer employee reopen.

## Technician workflow

- [ ] Confirm a technician sees assigned work and open unassigned tickets, not another technician's assigned ticket.
- [ ] Accept an open ticket; confirm assignee, In Progress status, assignment history, audit log, and employee notification.
- [ ] Try to accept the same ticket from a second technician session; confirm only one assignment succeeds.
- [ ] Move an assigned ticket through Pending and Resolved; confirm invalid transitions are blocked.
- [ ] Add a resolution note/comment and confirm it is visible to the requester.

## Administrator and reporting

- [ ] Assign and unassign a ticket; confirm assignment history and requester/technician notifications.
- [ ] Update priority and status; confirm audit entry.
- [ ] Create a technician and employee; update role, department, and activation state.
- [ ] Confirm an administrator cannot deactivate/demote their own account or remove the last active admin.
- [ ] Create and deactivate a category; confirm inactive category is unavailable on new ticket form.
- [ ] Filter ticket list by text, status, priority, category, assignee, dates, and pagination.
- [ ] Export CSV for a date range; inspect headings and values; run the Python summary tool.
- [ ] Verify dashboard/reports show database values and useful zero/empty states without seed rows.

## Responsive and deployment checks

- [ ] Inspect login, dashboard, ticket list, ticket details, and forms at desktop, tablet, and narrow mobile widths.
- [ ] Confirm mobile navigation opens and page/table content remains reachable.
- [ ] Confirm `.env`, SQL files, and `config/` are not directly downloadable through Apache.
- [ ] Confirm PHP logs contain no warnings/notices during the workflows above.
