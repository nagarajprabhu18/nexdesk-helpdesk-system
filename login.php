<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) go('dashboard.php');
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf();
    $email = strtolower(trim((string)($_POST['email'] ?? ''))); $password = (string)($_POST['password'] ?? '');
    $key = hash('sha256', ($_SERVER['REMOTE_ADDR'] ?? 'unknown') . '|' . $email);
    $rate = db()->prepare('SELECT COUNT(*) FROM login_attempts WHERE bucket_hash=? AND attempted_at > (UTC_TIMESTAMP() - INTERVAL 15 MINUTE)'); $rate->execute([$key]);
    if ((int)$rate->fetchColumn() >= 8) $error = 'Too many attempts. Please wait 15 minutes and try again.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') $error = 'Enter a valid email and password.';
    else {
        $q = db()->prepare('SELECT id,name,email,password_hash,role,is_active FROM users WHERE email=? LIMIT 1'); $q->execute([$email]); $account = $q->fetch();
        if ($account && $account['is_active'] && password_verify($password, $account['password_hash'])) {
            unset($account['password_hash']); session_regenerate_id(true); $_SESSION['user'] = $account; unset($_SESSION['login_attempts'][$key]);
            db()->prepare('UPDATE users SET last_login_at=UTC_TIMESTAMP() WHERE id=?')->execute([$account['id']]);
            db()->prepare('DELETE FROM login_attempts WHERE bucket_hash=?')->execute([$key]); audit('user.login'); go('dashboard.php');
        }
        db()->prepare('INSERT INTO login_attempts (bucket_hash,attempted_at) VALUES (?,UTC_TIMESTAMP())')->execute([$key]);
        $error = 'The email or password was not recognized.';
    }
}
?><!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Sign in · NexDesk</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"><link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet"><link href="<?= e(app_path('assets/css/app.css')) ?>" rel="stylesheet"></head><body class="auth-body"><main class="auth-layout"><section class="auth-brand-panel"><a class="brand brand-light" href="<?= e(app_path('index.php')) ?>"><span class="brand-mark"><i class="bi bi-life-preserver"></i></span><span>NexDesk<small>IT SERVICE DESK</small></span></a><div class="auth-message"><span class="eyebrow">SUPPORT THAT MOVES WORK FORWARD</span><h1>Your team’s<br>help desk, <em>in sync.</em></h1><p>One calm place to request help, keep work moving, and see every update along the way.</p><div class="auth-trust"><i class="bi bi-shield-check"></i> Secure, accountable support operations</div></div><div class="auth-decoration"><span></span><span></span><span></span></div></section><section class="auth-form-panel"><div class="auth-form-wrap"><div class="auth-mobile-brand"><span class="brand-mark"><i class="bi bi-life-preserver"></i></span>NexDesk</div><span class="eyebrow text-primary">WELCOME BACK</span><h2>Sign in to NexDesk</h2><p class="form-intro">Use your work account to continue.</p><?php if ($error): ?><div class="alert alert-danger"><?= e($error) ?></div><?php endif; ?><form method="post" class="vstack gap-3"><?= '<input type="hidden" name="_csrf" value="' . e(csrf_token()) . '">' ?><label class="form-label">Email address<input class="form-control form-control-lg" name="email" type="email" autocomplete="username" required value="<?= e($_POST['email'] ?? '') ?>" placeholder="you@company.com"></label><label class="form-label">Password<div class="password-wrap"><input class="form-control form-control-lg" id="password" name="password" type="password" autocomplete="current-password" required placeholder="Enter your password"><button type="button" class="password-toggle" data-password="password"><i class="bi bi-eye"></i></button></div></label><button class="btn btn-primary btn-lg w-100 mt-2" type="submit">Sign in <i class="bi bi-arrow-right ms-1"></i></button></form><p class="auth-switch">New to NexDesk? <a href="<?= e(app_path('register.php')) ?>">Create an employee account</a></p><p class="auth-legal">Access is monitored and protected by your organization.</p></div></section></main><script src="<?= e(app_path('assets/js/app.js')) ?>"></script></body></html>
