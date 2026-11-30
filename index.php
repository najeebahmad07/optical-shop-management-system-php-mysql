<?php
require_once __DIR__ . '/includes/auth.php';
start_secure_session();

if (current_user()) {
    redirect('dashboard.php');
}
redirect('login.php');
