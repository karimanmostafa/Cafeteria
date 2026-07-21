<?php
// صفحة جديدة بالكامل - مكانتش موجودة في المشروع خالص. أي يوزر عادي
// كان مستحيل يسجل لنفسه، الأدمن بس اللي يقدر يضيف يوزر يدوي (add-user).
$rooms = $db->query("SELECT * FROM rooms")->get();
$base  = $config['base_url'] ?? '/';
require BASE_PATH . 'partions/header.php';
?>
<div class="d-flex justify-content-center align-items-center py-5">
    <form method="POST" action="<?= $base ?>register-action" enctype="multipart/form-data" id="registerForm"
          class="p-5 rounded-4 shadow-lg w-100" style="max-width: 500px; background-color: #E7E1B1;" novalidate>
        <h1 class="text-center fw-bold mb-4 text-success">Create Account</h1>

        <?php if (!empty($_GET['error'])): ?>
            <div class="alert alert-danger py-2 text-center"><?= htmlspecialchars($_GET['error']) ?></div>
        <?php endif; ?>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Name</label>
            <input type="text" name="Name" class="form-control" required
                   value="<?= isset($_POST['Name']) ? xss($_POST['Name']) : '' ?>">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Email Address</label>
            <input type="email" name="email" class="form-control" required
                   value="<?= isset($_POST['email']) ? xss($_POST['email']) : '' ?>">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Password</label>
            <input type="password" name="password" class="form-control" required minlength="6">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Confirm Password</label>
            <input type="password" name="confirm_password" class="form-control" required minlength="6">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Ext:</label>
            <input type="text" name="extension" class="form-control">
        </div>

        <div class="mb-3">
            <label class="form-label fw-semibold text-success">Room No:</label>
            <select name="Room_ID" class="form-select" required>
                <option value="" selected disabled>Select Room</option>
                <?php foreach ($rooms as $room): ?>
                    <option value="<?= htmlspecialchars($room['ID']) ?>"><?= htmlspecialchars($room['Room_number']) ?></option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="mb-4">
            <label class="form-label fw-semibold text-success">Profile Picture (optional):</label>
            <input type="file" name="profile_picture" class="form-control" accept="image/*">
        </div>

        <button type="submit" class="btn btn-success w-100 btn-lg text-white fw-bold shadow-sm">Create Account</button>

        <div class="text-center mt-4">
            <a href="<?= $base ?>login" class="text-decoration-none fw-bold text-success">Already have an account? Login</a>
        </div>
    </form>
</div>

