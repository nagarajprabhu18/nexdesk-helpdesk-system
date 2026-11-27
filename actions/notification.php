<?php
require_once __DIR__.'/../includes/functions.php';
$user=require_login();
if($_SERVER['REQUEST_METHOD']!=='POST'){http_response_code(405);exit('Method not allowed.');}
verify_csrf();$id=(int)($_POST['id']??0);
$q=db()->prepare('SELECT ticket_id FROM notifications WHERE id=? AND user_id=?');$q->execute([$id,$user['id']]);$n=$q->fetch();
if(!$n){http_response_code(404);exit('Notification not found.');}
db()->prepare('UPDATE notifications SET is_read=1 WHERE id=?')->execute([$id]);
if($n['ticket_id'])go('tickets/view.php?id='.(int)$n['ticket_id']);go('notifications.php');
