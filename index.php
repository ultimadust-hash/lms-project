<?php
require_once __DIR__ . '/includes/auth.php';

if (is_logged_in()) {
    redirect(current_role() . '/index.php');
}

redirect('auth/login.php');
