<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();

if (!isset($_SESSION['reset_email'])) {
    header("Location: " . $config['base_url'] . "forget-password");
    exit();
}

$error = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $code  = trim($_POST['code'] ?? '');
    $email = $_SESSION['reset_email'];

    $user = $db->query("SELECT * FROM users WHERE `E-mail` = :email AND Reset_token = :code", [
        'email' => $email,
        'code'  => $code
    ])->find();

    if ($user) {
        header("Location: " . $config['base_url'] . "reset-password");
        exit();
    }
    $error = 'Invalid verification code!';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8"><title>Verify Code</title>
    <link rel="stylesheet" href="<?= $config['base_url'] ?>public/css/bootstrap.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style> body{ background-color:#FBF5DD; } .box{ width:400px; margin:60px auto; background:white; padding:40px; border-radius:15px; box-shadow:0 4px 10px rgba(0,0,0,0.1); } h2{ color:#0D530E; text-align:center; margin-bottom:20px; font-weight:bold;} .btn-verify{ background:#0D530E; color:white; width:100%; } .btn-verify:hover{ background-color:#306D29; } </style>
</head>
<body>
<?php include BASE_PATH . 'partions/user-navbar.php'; ?>
<div class="box">
    <h2>Verification Code</h2>

    <?php if ($error): ?>
        <div class="alert alert-danger"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <form action="" method="POST">
        <label class="form-label" style="font-weight:bold; color:#306D29;">Enter 4-Digit Code</label>
        <input type="text" name="code" class="form-control mb-3" placeholder="Enter verification code" required>
        <button type="submit" class="btn btn-verify">Verify</button>
    </form>
</div>
</body>
</html>
