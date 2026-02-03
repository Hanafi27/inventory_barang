<?php
require_once '../config/config.php';
require_once '../config/database.php';

if (isLoggedIn()) {
    logActivity('Logout', 'User berhasil logout dari sistem');
}

session_destroy();
redirect('/auth/login.php'); // If this does not work, try: redirect('auth/login.php'); 