<?php
require_once __DIR__ . '/includes/functions.php';
if (current_user()) go('dashboard.php');
go('login.php');
