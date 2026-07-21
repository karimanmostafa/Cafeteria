<?php
define('BASE_PATH', __DIR__ . DIRECTORY_SEPARATOR);
session_start();

$config = require BASE_PATH . 'config.php';
require_once BASE_PATH . 'Database.php';
require_once BASE_PATH . 'functions.php';
require_once BASE_PATH . 'Response.php';

$db = new Database();

// كانت هنا مشكلة كبيرة: كان بيدور على $_SESSION['user_id']
// وده مفتاح محدش بيحطه في أي مكان في المشروع فعليًا (login_controller.php
// بيحط $_SESSION['user']['id'] جوه array). ونتيجة كده كان router.php
// مبيتحملش خالص لأنه كان جوه الـ if.
$currentUser = null;
if (isset($_SESSION['user']['id'])) {
    $currentUser = $db->query("SELECT * FROM users WHERE ID = :id", [
        'id' => $_SESSION['user']['id']
    ])->find();

    if ($currentUser) {
        $_SESSION['user']['role'] = $currentUser['role'] ?? 'user';
    } else {
        // اليوزر اتمسح من الداتابيز بس السيشن لسه فاتحة له
        unset($_SESSION['user']);
    }
}

// الراوتر لازم يتحمل دايمًا (مش بس لما يكون فيه يوزر مسجل دخول)
// عشان صفحات زي /login تفضل شغالة للزوار.
require BASE_PATH . 'router.php';
