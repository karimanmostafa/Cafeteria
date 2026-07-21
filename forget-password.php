<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();

$message = null;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email'] ?? '');

    // كان الكود القديم بيبني SQL بـ string concatenation مباشرة من
    // $_POST['email'] - ده ثغرة SQL Injection. اتحول لـ prepared statement.
    $user = $db->query("SELECT * FROM users WHERE `E-mail` = :email", ['email' => $email])->find();

    if ($user) {
        $code = random_int(1000, 9999);
        $db->query("UPDATE users SET Reset_token = :code WHERE `E-mail` = :email", [
            'code'  => $code,
            'email' => $email
        ]);
        $_SESSION['reset_email'] = $email;

        // ملحوظة أمان: إظهار الكود في alert للمستخدم مباشرة (بدل إرساله
        // بإيميل حقيقي) مقبول للتجربة/التطوير بس، مش للإنتاج الفعلي.
        $message = ['type' => 'success', 'text' => "Your Verification Code is: $code", 'redirect' => $config['base_url'] . 'verify-code'];
    } else {
        $message = ['type' => 'error', 'text' => 'Email not found!'];
    }
}

$base = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
?>
<div class="d-flex justify-content-center align-items-center py-5">
    <form method="POST" action="" class="p-5 rounded-4 shadow-lg w-100" style="max-width: 450px; background-color: #E7E1B1;" novalidate>
        <h1 class="text-center fw-bold mb-5 text-success">Forgot Password</h1>

        <?php if ($message): ?>
            <div class="alert alert-<?= $message['type'] === 'success' ? 'success' : 'danger' ?> py-2 text-center">
                <?= htmlspecialchars($message['text']) ?>
            </div>
        <?php endif; ?>

        <p class="text-center text-secondary mb-4" style="font-size: 14.5px;">
            Enter your email address and we'll send you a verification code to reset your password.
        </p>

        <!-- email -->
        <div class="mb-4">
            <label for="email" class="form-label fw-semibold text-success">Email Address</label>
            <input type="email" name="email" id="email" class="form-control form-control-lg border-2 border-success" placeholder="name@gmail.com" required
             value="<?= isset($_POST['email']) ? xss($_POST['email']) : '' ?>">
            <div class="invalid-feedback">Please enter a valid email.</div>
        </div>

        <!-- send code -->
        <button type="submit" class="btn btn-success w-100 btn-lg text-white fw-bold mt-2 shadow-sm">Send Code</button>

        <div class="text-center mt-4">
            <a href="<?= $base ?>login" class="text-decoration-none fw-bold text-success">Back to Login</a>
        </div>
    </form>
</div>

<?php if ($message && !empty($message['redirect'])): ?>
<script>
    window.location.href = <?= json_encode($message['redirect']) ?>;
</script>
<?php endif; ?>
