<?php
// ملف جديد - مكانش موجود أصلاً، مفيش طريقة كانت متاحة لليوزر يعمل logout.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$_SESSION = [];
session_destroy();

$config = require __DIR__ . '/config.php';
header('Location: ' . $config['base_url'] . 'login');
exit();
