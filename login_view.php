<?php
$base = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
?>

<style>
    /* منع التكبير وتثبيت حجم الخط عند الضغط */
    .form-control {
        font-size: 16px !important; /* هذا الحجم يمنع زووم الآيفون والاندرويد */
    }

    .form-control:focus {
        box-shadow: none !important;
        border-color: #198754 !important;
        outline: none !important;
        /* نثبت الحجم حتى عند التركيز */
        transform: none !important; 
    }
</style>

<div class="d-flex justify-content-center align-items-center py-5">
    <form method="POST" action="<?= $base ?>login-action" id="loginForm" class="p-5 rounded-4 shadow-lg w-100" style="max-width: 450px; background-color: #E7E1B1;" novalidate>
        <h1 class="text-center fw-bold mb-5 text-success">Cafeteria Login</h1>

        <?php if (($_GET['error'] ?? '') === 'invalid'): ?>
            <div class="alert alert-danger py-2 text-center">Invalid email or password.</div>
        <?php endif; ?>

        <!-- email -->
        <div class="mb-4">
            <label for="email" class="form-label fw-semibold text-success">Email Address</label>
            <input type="email" name="email" id="email" class="form-control form-control-lg border-2 border-success" placeholder="name@gmail.com" required
                   value="<?= isset($_POST['email']) ? xss($_POST['email']) : '' ?>">
            <div class="invalid-feedback">Please enter a valid email.</div>
        </div>

        <!-- pass -->
        <div class="mb-4">
            <label for="password" class="form-label fw-semibold text-success">Password</label>
            <input type="password" name="password" id="password" class="form-control form-control-lg border-2 border-success" placeholder="Enter password" required minlength="6">
            <div class="invalid-feedback">Password must be at least 6 characters.</div>
        </div>

        <!-- login -->
        <button type="submit" class="btn btn-success w-100 btn-lg text-white fw-bold mt-2 shadow-sm">Login</button>

        <div class="text-center mt-4">
            <a href="<?= $base ?>forget-password" class="text-decoration-none fw-bold text-success">Forget Password?</a>
        </div>
        <div class="text-center mt-2">
            <a href="<?= $base ?>register" class="text-decoration-none fw-bold text-secondary">Create an account</a>
        </div>
    </form>
</div>

<script>
    document.getElementById('loginForm').addEventListener('submit', function(event) {
        if (!this.checkValidity()) {
            event.preventDefault();
            event.stopPropagation();
            this.classList.add('was-validated');
        }
    });
</script>