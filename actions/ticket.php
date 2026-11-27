<?php
declare(strict_types=1);

require_once __DIR__ . '/../includes/functions.php';
$user = require_login();

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    exit('Method not allowed.');
}
verify_csrf();

$action = (string)($_POST['action'] ?? '');
$ticketId = max(0, (int)($_POST['ticket_id'] ?? 0));
$ticket = ticket_access($user, $ticketId);
$pdo = db();

if ($action === 'accept') {
    if ($user['role'] !== 'technician' || $ticket['assigned_to'] !== null || $ticket['status'] !== 'Open') {
        http_response_code(403);
        exit('This ticket is not available to accept.');
    }

    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare("UPDATE tickets SET assigned_to=?,status='In Progress' WHERE id=? AND assigned_to IS NULL AND status='Open'");
        $update->execute([$user['id'], $ticketId]);
        if (!$update->rowCount()) {
            throw new RuntimeException('Ticket was already claimed.');
        }
        $pdo->prepare('INSERT INTO ticket_assignments (ticket_id,technician_id,assigned_by) VALUES (?,?,?)')
            ->execute([$ticketId, $user['id'], $user['id']]);
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        flash('danger', 'This ticket was just accepted by another technician.');
        go('tickets/view.php?id=' . $ticketId);
    }
    audit('ticket.accepted', $ticketId);
    notify((int)$ticket['created_by'], $ticketId, "Your ticket {$ticket['ticket_number']} is now being worked on.");
    flash('success', 'Ticket accepted and moved to In Progress.');
    go('tickets/view.php?id=' . $ticketId);
}

if ($action === 'comment') {
    if ($ticket['status'] === 'Closed') {
        flash('danger', 'Closed tickets no longer accept updates.');
        go('tickets/view.php?id=' . $ticketId);
    }
    if ($user['role'] === 'technician' && (int)$ticket['assigned_to'] !== (int)$user['id']) {
        http_response_code(403);
        exit('Accept or receive this ticket before commenting.');
    }

    $body = trim((string)($_POST['body'] ?? ''));
    if (text_length($body) < 2 || text_length($body) > 5000) {
        flash('danger', 'Comment must be between 2 and 5,000 characters.');
        go('tickets/view.php?id=' . $ticketId);
    }
    $pdo->prepare('INSERT INTO comments (ticket_id,user_id,body) VALUES (?,?,?)')
        ->execute([$ticketId, $user['id'], $body]);
    audit('ticket.comment_added', $ticketId);

    $recipients = array_unique([(int)$ticket['created_by'], (int)($ticket['assigned_to'] ?? 0)]);
    foreach ($recipients as $recipient) {
        if ($recipient > 0 && $recipient !== (int)$user['id']) {
            notify($recipient, $ticketId, "New update on {$ticket['ticket_number']}.");
        }
    }
    flash('success', 'Your update was added.');
    go('tickets/view.php?id=' . $ticketId);
}

if ($action === 'status') {
    $nextStatus = (string)($_POST['status'] ?? '');
    $validStatuses = ['Open', 'Assigned', 'In Progress', 'Pending', 'Resolved', 'Closed'];
    if (!in_array($nextStatus, $validStatuses, true)) {
        flash('danger', 'Choose a valid status.');
        go('tickets/view.php?id=' . $ticketId);
    }

    $currentStatus = $ticket['status'];
    $allowed = $user['role'] === 'admin';
    if ($user['role'] === 'employee') {
        $allowed = $currentStatus === 'Resolved' && $nextStatus === 'Open';
    } elseif ($user['role'] === 'technician' && (int)$ticket['assigned_to'] === (int)$user['id']) {
        $allowed = match ($currentStatus) {
            'Assigned' => $nextStatus === 'In Progress',
            'In Progress' => in_array($nextStatus, ['Pending', 'Resolved'], true),
            'Pending' => in_array($nextStatus, ['In Progress', 'Resolved'], true),
            default => false,
        };
    }
    if (!$allowed) {
        http_response_code(403);
        exit('This status change is not allowed for your account.');
    }

    $resolutionNote = trim((string)($_POST['resolution_note'] ?? ''));
    if ($nextStatus === 'Resolved' && $user['role'] === 'technician'
        && (text_length($resolutionNote) < 10 || text_length($resolutionNote) > 2000)) {
        flash('danger', 'Add a resolution note between 10 and 2,000 characters.');
        go('tickets/view.php?id=' . $ticketId);
    }

    $resolvedAt = in_array($nextStatus, ['Resolved', 'Closed'], true) ? 'NOW()' : 'NULL';
    $closedAt = $nextStatus === 'Closed' ? 'NOW()' : 'NULL';
    $pdo->beginTransaction();
    try {
        $update = $pdo->prepare("UPDATE tickets SET status=?,resolved_at={$resolvedAt},closed_at={$closedAt} WHERE id=?");
        $update->execute([$nextStatus, $ticketId]);
        if ($nextStatus === 'Resolved' && $user['role'] === 'technician') {
            $pdo->prepare('INSERT INTO comments (ticket_id,user_id,body) VALUES (?,?,?)')
                ->execute([$ticketId, $user['id'], $resolutionNote]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }

    audit('ticket.status_changed', $ticketId, null, ['from' => $currentStatus, 'to' => $nextStatus]);
    if ($nextStatus === 'Resolved' && $user['role'] === 'technician') {
        audit('ticket.resolution_note_added', $ticketId);
    }
    if ((int)$ticket['created_by'] !== (int)$user['id']) {
        notify((int)$ticket['created_by'], $ticketId, "{$ticket['ticket_number']} status changed to {$nextStatus}.");
    }
    flash('success', "Ticket status changed to {$nextStatus}.");
    go('tickets/view.php?id=' . $ticketId);
}

if ($action === 'priority') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }
    $priority = (string)($_POST['priority'] ?? '');
    if (!in_array($priority, ['Low', 'Medium', 'High', 'Critical'], true)) {
        flash('danger', 'Choose a valid priority.');
        go('tickets/view.php?id=' . $ticketId);
    }
    $oldPriority = $ticket['priority'];
    $pdo->prepare('UPDATE tickets SET priority=? WHERE id=?')->execute([$priority, $ticketId]);
    audit('ticket.priority_changed', $ticketId, null, ['from' => $oldPriority, 'to' => $priority]);
    notify((int)$ticket['created_by'], $ticketId, "{$ticket['ticket_number']} priority changed to {$priority}.");
    flash('success', 'Ticket priority updated.');
    go('tickets/view.php?id=' . $ticketId);
}

if ($action === 'assign') {
    if ($user['role'] !== 'admin') {
        http_response_code(403);
        exit('Administrator access required.');
    }
    $technicianId = (int)($_POST['technician_id'] ?? 0);
    $technician = null;
    if ($technicianId > 0) {
        $lookup = $pdo->prepare("SELECT id,name FROM users WHERE id=? AND role='technician' AND is_active=1");
        $lookup->execute([$technicianId]);
        $technician = $lookup->fetch();
        if (!$technician) {
            flash('danger', 'Choose an active technician.');
            go('tickets/view.php?id=' . $ticketId);
        }
    }

    $pdo->beginTransaction();
    try {
        $pdo->prepare('UPDATE ticket_assignments SET unassigned_at=NOW() WHERE ticket_id=? AND unassigned_at IS NULL')
            ->execute([$ticketId]);
        $pdo->prepare("UPDATE tickets SET assigned_to=?,status=CASE WHEN ? IS NULL AND status='Assigned' THEN 'Open' WHEN ? IS NOT NULL AND status='Open' THEN 'Assigned' ELSE status END WHERE id=?")
            ->execute([$technicianId ?: null, $technicianId ?: null, $technicianId ?: null, $ticketId]);
        if ($technician) {
            $pdo->prepare('INSERT INTO ticket_assignments (ticket_id,technician_id,assigned_by) VALUES (?,?,?)')
                ->execute([$ticketId, $technicianId, $user['id']]);
        }
        $pdo->commit();
    } catch (Throwable $error) {
        $pdo->rollBack();
        throw $error;
    }

    audit('ticket.assigned', $ticketId, $technicianId ?: null, ['to' => $technician['name'] ?? 'Unassigned']);
    if ($technician) {
        notify($technicianId, $ticketId, "Ticket {$ticket['ticket_number']} was assigned to you.");
    }
    $assignmentMessage = $technician
        ? "{$ticket['ticket_number']} was assigned to {$technician['name']}."
        : "{$ticket['ticket_number']} is now unassigned.";
    notify((int)$ticket['created_by'], $ticketId, $assignmentMessage);
    flash('success', 'Ticket assignment updated.');
    go('tickets/view.php?id=' . $ticketId);
}

http_response_code(400);
exit('Unknown ticket action.');
