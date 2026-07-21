<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    $user = $db->query("SELECT * FROM users WHERE `E-mail` = :email", ['email' => $email])->find();

    if ($user && password_verify($password, $user['Password'])) {
        $_SESSION['user'] = [
            'id'    => $user['ID'],
            'name'  => $user['Name'],
            'role'  => $user['role'],
            'email' => $user['E-mail'],
            'ext'   => $user['Ext'] ?? '',
            'image' => $user['Profile_picture'] ?? '',
        ];

        // تنضيف قيمة الـ role من أي مسافات زيادة قبل المقارنة
        $role = trim($user['role'] ?? '');

        // كانت هنا المشكلة: كان بيوجه الأدمن على $config['base_url'] بس (يعني '/')
        // وده نفس الروت اللي معمول له map في routes.php لصفحة home.php،
        // فكان الأدمن بيوصل لنفس صفحة اليوزر العادي بدل الداشبورد.
        // الحل: نوجهه صراحة لـ route '/dashboard' المعرف في routes.php
        $target = ($role === 'admin')
            ? $config['base_url'] . 'dashboard'
            : $config['base_url'] . 'home';

        header('Location: ' . $target);
        exit();
    }

    header('Location: ' . $config['base_url'] . 'login?error=invalid');
    exit();
}

header('Location: ' . $config['base_url'] . 'login');
exit();