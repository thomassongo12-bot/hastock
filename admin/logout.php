<?php
define('BASE_PATH', dirname(__DIR__));
require_once BASE_PATH . '/config/config.php';
require_once BASE_PATH . '/includes/functions.php';
require_once BASE_PATH . '/includes/auth.php';

if (session_status() === PHP_SESSION_NONE) session_start();
logoutAdmin();
setFlash('success', 'Vous avez été déconnecté avec succès.');
redirect('/admin/login.php');
