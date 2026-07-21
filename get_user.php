<?php
require_once './init.php';

if (ob_get_level() > 0) {
    ob_clean();
}

header('Content-Type: application/json; charset=utf-8');

if (isset($_SESSION['user'])) {
    echo json_encode($_SESSION['user'], JSON_UNESCAPED_UNICODE);
} else {
    echo json_encode([
        'error'   => true,
        'message' => 'لم يتم تسجيل الدخول'
    ], JSON_UNESCAPED_UNICODE);
}

exit;
