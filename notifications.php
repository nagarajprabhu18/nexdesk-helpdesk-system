<?php
require_once __DIR__.'/includes/functions.php';$user=require_login();$pageTitle='Notifications';
$q=db()->prepare('SELECT n.*,t.ticket_number FROM notifications n LEFT JOIN tickets t ON t.id=n.ticket_id WHERE n.user_id=? ORDER BY n.created_at DESC LIMIT 50');$q->execute([$user['id']]);$items=$q->fetchAll();require __DIR__.'/includes/header.php';
?>
<div class="page-heading"><div><span class="eyebrow">UPDATES</span><h1>Notifications</h1><p>Changes and new activity on your tickets.</p></div></div>
<section class="notification-list panel">
<?php if(!$items):?><div class="empty-state"><span><i class="bi bi-bell-slash"></i></span><h3>You're all caught up</h3><p>Ticket updates will appear here.</p></div><?php else:foreach($items as $n):?>
<div class="notification-row <?=$n['is_read']?'':'unread'?>"><span class="notification-icon"><i class="bi bi-ticket-perforated"></i></span><div class="notification-copy"><p><?=e($n['message'])?></p><small><?=e(formatted_date($n['created_at']))?></small></div><?php if($n['ticket_id']):?><form method="post" action="<?=e(app_path('actions/notification.php'))?>"><input type="hidden" name="_csrf" value="<?=e(csrf_token())?>"><input type="hidden" name="id" value="<?=(int)$n['id']?>"><button class="btn btn-sm btn-light">Open ticket <i class="bi bi-arrow-up-right"></i></button></form><?php endif;?></div>
<?php endforeach;endif;?></section><?php require __DIR__.'/includes/footer.php';?>
