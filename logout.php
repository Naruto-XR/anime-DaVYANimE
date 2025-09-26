<?php
session_start();
require_once 'functions.php';

// مسح جلسة التحقق من الإدارة
unset($_SESSION['admin_verified']);

// تسجيل الخروج
logout();
?>

