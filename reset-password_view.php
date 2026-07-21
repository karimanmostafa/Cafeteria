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
    $new_pass     = $_POST['password'] ?? '';
    $confirm_pass = $_POST['confirm_password'] ?? '';
    $email        = $_SESSION['reset_email'];

    if ($new_pass === '' || strlen($new_pass) < 6) {
        $error = 'Password must be at least 6 characters.';
    } elseif ($new_pass !== $confirm_pass) {
        $error = 'Passwords do not match!';
    } else {
        $db->query("UPDATE users SET Password = :password, Reset_token = NULL WHERE `E-mail` = :email", [
            'password' => password_hash($new_pass, PASSWORD_BCRYPT),
            'email'    => $email
        ]);
        unset($_SESSION['reset_email']);

        header('Location: ' . $config['base_url'] . 'login?reset=success');
        exit();
    }
}

$base = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
?>
<style>
  .auth-wrap {
    min-height: 80vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 40px 20px;
  }
  .auth-card {
    background: #fff;
    border-radius: 22px;
    box-shadow: 0 10px 40px rgba(13,83,14,0.12);
    padding: 44px 40px;
    width: 100%;
    max-width: 440px;
  }
  .auth-logo {
    width: 60px; height: 60px;
    background: #0D530E;
    border-radius: 18px;
    display: flex; align-items: center; justify-content: center;
    margin: 0 auto 18px;
    font-size: 28px; color: #FBF5DD;
  }
  .auth-card h1 { text-align: center; font-size: 24px; font-weight: 800; color: #0D530E; margin-bottom: 6px; }
  .auth-subtitle { text-align: center; color: #888; font-size: 13.5px; margin-bottom: 30px; }
  .auth-card label { font-weight: 700; font-size: 13.5px; color: #0D530E; margin-bottom: 6px; display: block; }
  .auth-card .form-control {
    border-radius: 12px;
    border: 1.5px solid #e3ede2;
    padding: 12px 16px;
    font-size: 14.5px;
    background: #FBF5DD;
  }
  .auth-card .form-control:focus {
    border-color: #0D530E;
    box-shadow: 0 0 0 0.2rem rgba(13,83,14,0.12);
    background: #fff;
  }
  .auth-submit-btn {
    background: #0D530E;
    color: #FBF5DD;
    font-weight: 800;
    border: none;
    border-radius: 12px;
    padding: 13px;
    width: 100%;
    font-size: 15px;
    margin-top: 10px;
    transition: all 0.2s ease;
  }
  .auth-submit-btn:hover {
    background: #0a4010;
    transform: translateY(-2px);
    box-shadow: 0 8px 20px rgba(13,83,14,0.25);
    color: #FBF5DD;
  }
</style>

<div class="auth-wrap">
  <form method="POST" class="auth-card">
    <div class="auth-logo"><i class="bi bi-shield-lock-fill"></i></div>
    <h1>Reset Password</h1>
    <p class="auth-subtitle">Enter a new password for your account</p>

    <?php if ($error): ?>
      <div class="alert alert-danger py-2 text-center" style="border-radius: 12px;"><?= htmlspecialchars($error) ?></div>
    <?php endif; ?>

    <div class="mb-3">
      <label>New Password</label>
      <input type="password" name="password" class="form-control" placeholder="Enter new password" required minlength="6">
    </div>
    <div class="mb-2">
      <label>Confirm Password</label>
      <input type="password" name="confirm_password" class="form-control" placeholder="Confirm password" required minlength="6">
    </div>
    <button type="submit" class="auth-submit-btn">
      <i class="bi bi-check-lg me-1"></i> Reset Password
    </button>
  </form>
</div>

<?php require BASE_PATH . 'partions/footer.php'; ?>