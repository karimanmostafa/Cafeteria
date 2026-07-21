<?php
// نفس منطق بناء رابط الصورة المستخدم في admin-navbar.php - موحّد مع
// $base بدل أي هاردكود عشان الصورة تشتغل صح مهما كان إعداد السيرفر.
if (!isset($config)) {
    $config = require BASE_PATH . 'config.php';
}
$base = $config['base_url'] ?? '/';

function edit_profile_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}

$avatarSrc = edit_profile_avatar_url($admin_profile_data['Profile_picture'] ?? '', $base);
?>
<style>
  .edit-hero {
    background: linear-gradient(135deg, #0D530E 0%, #14711a 100%);
    border-radius: 20px;
    padding: 32px 36px;
    color: #FBF5DD;
    margin-bottom: 28px;
    box-shadow: 0 10px 30px rgba(13,83,14,0.18);
  }

  .edit-hero h1 {
    font-size: 26px;
    font-weight: 800;
    margin: 0 0 4px;
  }

  .edit-hero p {
    margin: 0;
    opacity: 0.85;
    font-size: 14.5px;
  }

  .edit-profile-card {
    background: #fff;
    border-radius: 18px;
    padding: 30px;
    box-shadow: 0 4px 18px rgba(0,0,0,0.05);
  }

  .avatar-upload-wrap {
    display: flex;
    align-items: center;
    gap: 22px;
    margin-bottom: 28px;
    flex-wrap: wrap;
  }

  .avatar-preview {
    width: 100px;
    height: 100px;
    border-radius: 50%;
    object-fit: cover;
    border: 3px solid #0D530E;
    background: #FBF5DD;
  }

  .avatar-upload-btn {
    background: rgba(13,83,14,0.08);
    color: #0D530E;
    font-weight: 700;
    font-size: 14px;
    border: 1px dashed #0D530E;
    border-radius: 12px;
    padding: 10px 18px;
    cursor: pointer;
    display: inline-flex;
    align-items: center;
    gap: 8px;
    transition: all .2s ease;
  }

  .avatar-upload-btn:hover {
    background: rgba(13,83,14,0.15);
  }

  .avatar-hint {
    font-size: 12.5px;
    color: #888;
    margin-top: 6px;
  }

  .form-section-title {
    font-weight: 800;
    color: #0D530E;
    font-size: 16px;
    margin: 26px 0 14px;
    padding-top: 10px;
    border-top: 1px solid #f0f0f0;
  }

  .form-section-title:first-of-type {
    border-top: none;
    margin-top: 0;
    padding-top: 0;
  }

  .form-label {
    font-weight: 700;
    font-size: 13.5px;
    color: #333;
    margin-bottom: 6px;
  }

  .form-hint {
    font-size: 12px;
    color: #999;
    font-weight: 500;
  }

  .alert-custom-error {
    background: rgba(220,53,69,0.08);
    border: 1px solid rgba(220,53,69,0.25);
    color: #DC3545;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 22px;
    font-size: 14px;
  }

  .alert-custom-success {
    background: rgba(13,83,14,0.08);
    border: 1px solid rgba(13,83,14,0.25);
    color: #0D530E;
    border-radius: 12px;
    padding: 14px 18px;
    margin-bottom: 22px;
    font-size: 14px;
    font-weight: 700;
  }

  .cancel-btn {
    background: transparent;
    border: 1px solid rgba(0,0,0,0.15);
    color: #555;
    font-weight: 700;
    border-radius: 12px;
    padding: 10px 22px;
  }

  .cancel-btn:hover {
    background: #f5f5f5;
    color: #333;
  }
</style>

<div class="container my-4" style="max-width: 780px;">

  <div class="edit-hero">
    <h1><i class="bi bi-pencil-square me-2"></i>Edit Profile</h1>
    <p>Update your account information and profile picture.</p>
  </div>

  <?php if (!empty($errors)): ?>
    <div class="alert-custom-error">
      <ul class="mb-0 ps-3">
        <?php foreach ($errors as $err): ?>
          <li><?= htmlspecialchars($err) ?></li>
        <?php endforeach; ?>
      </ul>
    </div>
  <?php endif; ?>

  <?php if ($success): ?>
    <div class="alert-custom-success">
      <i class="bi bi-check-circle-fill me-1"></i> Your changes have been saved successfully.
    </div>
  <?php endif; ?>

  <div class="edit-profile-card">
    <form method="POST" enctype="multipart/form-data" novalidate>

      <div class="form-section-title">Profile Picture</div>
      <div class="avatar-upload-wrap">
        <img id="avatarPreview" class="avatar-preview"
             src="<?= htmlspecialchars($avatarSrc) ?>"
             alt="Admin"
             onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 100 100%22><circle cx=%2250%22 cy=%2250%22 r=%2250%22 fill=%22%23EFE6C8%22/><circle cx=%2250%22 cy=%2240%22 r=%2217%22 fill=%22%230D530E%22/><path d=%22M12 88c0-21 17-33 38-33s38 12 38 33%22 fill=%22%230D530E%22/></svg>'">

        <div>
          <label class="avatar-upload-btn" for="profilePictureInput">
            <i class="bi bi-upload"></i> Choose New Photo
          </label>
          <input type="file" id="profilePictureInput" name="profile_picture" accept=".jpg,.jpeg,.png,.webp" hidden>
          <div class="avatar-hint">JPG, PNG or WEBP — max 3MB.</div>
        </div>
      </div>

      <div class="form-section-title">Basic Information</div>
      <div class="row g-3">
        <div class="col-md-6">
          <label class="form-label">Name</label>
          <input type="text" name="name" class="form-control"
                 value="<?= htmlspecialchars($_POST['name'] ?? $admin_profile_data['Name'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Email</label>
          <input type="email" name="email" class="form-control"
                 value="<?= htmlspecialchars($_POST['email'] ?? $admin_profile_data['E-mail'] ?? '') ?>" required>
        </div>
        <div class="col-md-6">
          <label class="form-label">Extension (Ext)</label>
          <input type="text" name="ext" class="form-control"
                 value="<?= htmlspecialchars($_POST['ext'] ?? $admin_profile_data['Ext'] ?? '') ?>">
        </div>
        <div class="col-md-6">
          <label class="form-label">Role</label>
          <input type="text" class="form-control" value="<?= htmlspecialchars(ucfirst($admin_profile_data['role'] ?? 'admin')) ?>" disabled>
        </div>
      </div>

      <div class="form-section-title">Change Password <span class="form-hint">(optional)</span></div>
      <div class="row g-3">
        <div class="col-md-4">
          <label class="form-label">Current Password</label>
          <input type="password" name="current_password" class="form-control" autocomplete="current-password">
        </div>
        <div class="col-md-4">
          <label class="form-label">New Password</label>
          <input type="password" name="new_password" class="form-control" autocomplete="new-password">
        </div>
        <div class="col-md-4">
          <label class="form-label">Confirm Password</label>
          <input type="password" name="confirm_password" class="form-control" autocomplete="new-password">
        </div>
      </div>

      <div class="d-flex gap-2 justify-content-end mt-4">
        <a href="<?= htmlspecialchars($base) ?>admin-profile" class="cancel-btn">Cancel</a>
        <button type="submit" class="confirm-btn px-4 py-2">
          <i class="bi bi-check-lg me-1"></i> Save Changes
        </button>
      </div>

    </form>
  </div>

</div>

<script>
  document.getElementById('profilePictureInput').addEventListener('change', function (e) {
    const file = e.target.files[0];
    if (!file) return;
    const reader = new FileReader();
    reader.onload = function (ev) {
      document.getElementById('avatarPreview').src = ev.target.result;
    };
    reader.readAsDataURL(file);
  });
</script>