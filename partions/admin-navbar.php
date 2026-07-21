<?php

/** @var string $current_admin_name */
/** @var string $current_admin_image */

// لو الصفحة اللي فاتحة الناف بار مبعتتش $current_admin_name / $current_admin_image
// (زي admin-profile هنا)، بنجيبهم من السيشن بتاع اليوزر اللي عمل تسجيل دخول،
// عشان الاسم والصورة يظهروا في كل صفحات الأدمن مش بس اللي بتبعتهم يدوي.
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
if (empty($current_admin_name)) {
    $current_admin_name = $_SESSION['user']['name'] ?? '';
}
if (empty($current_admin_image)) {
    $current_admin_image = $_SESSION['user']['image'] ?? '';
}

// كان الملف ده فيه <!DOCTYPE html><html><head>...<body> كاملين جواه،
// مع إنه partial بيتحمّل بعد header.php وقبل باقي الصفحة و footer.php.
// النتيجة كانت HTML متكرر/متداخل غلط (<html> جوه <html>)، وده كان بيبوظ
// تفعيل جافاسكريبت البوتستراب فالسهم (dropdown) كان بيتعرض بس مايفتحش.
// اتشالت الوسوم دي خالص وبقى الملف partial حقيقي.

// لازم $config عشان نبني مسار الصورة صح (مش هاردكود /images/ اللي غلط).
if (!isset($config)) {
    $config = require BASE_PATH . 'config.php';
}
$base = $config['base_url'] ?? '/';

/**
 * بيبني رابط صورة صحيح من قيمة العمود Profile_picture زي ما هي
 * في الداتا بيز (زي "images/Boy1.jpeg" أو "images\Girl1.jpeg" بسلاش
 * مقلوب لأن بعض الصفوف اتسجلت من ويندوز مباشرة).
 */
function admin_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}

$adminAvatarSrc = admin_avatar_url($current_admin_image, $base);
?>
<?php global $current_url; ?>
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
<link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">

<style>
    body {
      font-family: 'Segoe UI', sans-serif !important;
      background: #FBF5DD !important;
    }

    a {
      text-decoration: none !important;
    }

    .custom-navbar {
      background-color: #0D530E !important;
      background: #0D530E !important;
      border-radius: 20px !important;
      padding: 12px 24px !important;
      border: 1px solid rgba(251, 245, 221, 0.2) !important;

    }

    .menu-toggle-btn {
      background: transparent !important;
      border: none !important;
      color: #FBF5DD !important;
      font-size: 26px !important;
      padding: 0 !important;
      cursor: pointer !important;
      display: flex !important;
      align-items: center !important;
      transition: transform 0.2s ease !important;
    }

    .menu-toggle-btn:hover {
      transform: scale(1.05) !important;
      color: #ffffff !important;
    }

    .brand {
      font-weight: 800 !important;
      font-size: 22px !important;
      color: #FBF5DD !important;
      text-decoration: none !important;
    }

    .brand,
    .brand:focus,
    .brand:active,
    .brand:focus-visible {
      outline: none !important;
      box-shadow: none !important;
      text-decoration: none !important;
    }

    .nav-links-desktop {
      display: flex !important;
      align-items: center !important;
      gap: 10px !important;
    }

    .nav-link-custom {
      text-decoration: none !important;
      color: rgba(251, 245, 221, 0.7) !important;
      font-weight: 700 !important;
      font-size: 15px !important;
      position: relative !important;
      padding: 8px 16px !important;
      transition: color 0.3s ease !important;
    }

    .nav-link-custom:hover,
    .nav-link-custom.active {
      color: #FBF5DD !important;
    }

    .nav-link-custom.active::after {
      content: '' !important;
      position: absolute !important;
      bottom: -4px !important;
      left: 16px !important;
      right: 16px !important;
      height: 3px !important;
      background-color: #FBF5DD !important;
      border-radius: 10px !important;
    }

    .login-btn {
      background-color: #FBF5DD !important;
      background: #FBF5DD !important;
      color: #0D530E !important;
      font-weight: 700 !important;
      padding: 10px 24px !important;
      border-radius: 30px !important;
      display: inline-block !important;
      transition: all 0.2s ease !important;
    }

    .login-btn:hover {
      background-color: #ffffff !important;
      background: #ffffff !important;
      color: #0D530E !important;
      box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15) !important;
    }

    /* ===== Admin menu (name + photo + arrow) في أقصى يمين الناف بار ===== */
    .admin-menu-btn {
      background: rgba(251, 245, 221, 0.12) !important;
      border: 1px solid rgba(251, 245, 221, 0.25) !important;
      border-radius: 30px !important;
      padding: 6px 14px 6px 6px !important;
      color: #FBF5DD !important;
      display: flex !important;
      align-items: center !important;
      gap: 10px !important;
      transition: background 0.2s ease !important;
    }

    .admin-menu-btn:hover,
    .admin-menu-btn:focus {
      background: rgba(251, 245, 221, 0.22) !important;
      color: #FBF5DD !important;
    }

    .admin-menu-btn::after {
      /* سهم الـ dropdown بلون فاتح بدل الأسود الافتراضي */
      filter: invert(93%) sepia(9%) saturate(454%) hue-rotate(2deg) brightness(103%) contrast(96%) !important;
    }

    .admin-topbar-img {
      width: 34px !important;
      height: 34px !important;
      object-fit: cover !important;
      border-radius: 50% !important;
      border: 2px solid #FBF5DD !important;
    }

    .admin-topbar-name {
      font-weight: 700 !important;
      font-size: 14px !important;
    }

    .admin-dropdown-menu {
      border-radius: 14px !important;
      border: none !important;
      overflow: hidden !important;
      margin-top: 10px !important;
    }

    .admin-dropdown-menu .dropdown-item {
      padding: 10px 18px !important;
      font-weight: 600 !important;
    }

    .admin-dropdown-menu .dropdown-item:active {
      background-color: #0D530E !important;
    }

    .custom-sidebar {
      background-color: #FBF5DD !important;
      background: #FBF5DD !important;
      border-right: 2px solid rgba(48, 109, 41, 0.15) !important;
      width: 300px !important;
    }

    .sidebar-header {
      border-bottom: 1px solid rgba(48, 109, 41, 0.1) !important;
      padding: 20px !important;
    }

    .custom-sidebar .brand {
      color: #0D530E !important;
    }

    .sidebar-link {
      display: flex !important;
      align-items: center !important;
      gap: 15px !important;
      text-decoration: none !important;
      color: #0D530E !important;
      font-weight: 700 !important;
      font-size: 16px !important;
      padding: 14px 20px !important;
      border-radius: 12px !important;
      margin-bottom: 8px !important;
      transition: all 0.2s ease !important;
    }

    .sidebar-link:hover,
    .sidebar-link.active {
      background-color: #0D530E !important;
      background: #0D530E !important;
      color: #FBF5DD !important;
    }

    .sidebar-admin-box {
      margin-top: auto !important;
      border-top: 1px solid rgba(48, 109, 41, 0.1) !important;
      padding-top: 20px !important;
      display: flex !important;
      align-items: center !important;
      justify-content: space-between !important;
    }

    .admin-img {
      width: 50px !important;
      height: 50px !important;
      object-fit: cover !important;
      border-radius: 10px !important;
      border: 2px solid #0D530E !important;
    }

    .admin-name {
      font-size: 15px !important;
      font-weight: 700 !important;
      color: #0D530E !important;
    }

    .admin-role {
      font-size: 12px !important;
      color: gray !important;
    }

    .sidebar-logout-btn {
      width: 38px !important;
      height: 38px !important;
      border-radius: 50% !important;
      background: rgba(220, 53, 69, 0.1) !important;
      color: #dc3545 !important;
      display: flex !important;
      align-items: center !important;
      justify-content: center !important;
      font-size: 16px !important;
      transition: all 0.2s ease !important;
      flex-shrink: 0 !important;
    }

    .sidebar-logout-btn:hover {
      background: #dc3545 !important;
      color: #fff !important;
    }

    .order-card,
    .menu-card {
      background: rgba(255, 255, 255, 0.4) !important;
      border-radius: 16px !important;
    }

    @media (min-width: 992px) {
      .border-divider {
        border-right: 2px solid rgba(13, 83, 14, 0.12) !important;
      }
    }

    .form-control,
    .form-select {
      border-radius: 10px !important;
      border: 1px solid rgba(0, 0, 0, 0.08) !important;
    }

    .form-control:focus,
    .form-select:focus {
      border-color: #0D530E !important;
      box-shadow: 0 0 0 0.25rem rgba(13, 83, 14, 0.15) !important;
    }

    .confirm-btn {
      background-color: #0D530E !important;
      color: #FBF5DD !important;
      border: none !important;
      border-radius: 12px !important;
      font-weight: 700 !important;
      transition: all 0.2s ease-in-out !important;
    }

    .confirm-btn:hover {
      background-color: #306D29 !important;
      box-shadow: 0 4px 12px rgba(13, 83, 14, 0.2) !important;
      transform: translateY(-1px) !important;
    }

    .product-item {
      transition: all 0.2s ease-in-out;
    }

    .product-item:hover {
      border-color: #0D530E !important;
      transform: translateY(-2px);
    }

    .custom-cart-table {
      table-layout: fixed !important;
      width: 100% !important;
      border-collapse: collapse !important;
    }

    .custom-cart-table td {
      padding: 12px 4px !important;
      vertical-align: middle !important;
      background: transparent !important;
      background-color: transparent !important;
      border-bottom: 1px solid rgba(0, 0, 0, 0.06) !important;
    }

    .cart-btn-wrapper {
      display: inline-flex !important;
      align-items: center !important;
      gap: 6px !important;
    }
  </style>

  <div class="container py-4">

    <nav class="custom-navbar shadow-sm d-flex align-items-center justify-content-between">

      <div class="d-flex align-items-center gap-3">
        <button class="menu-toggle-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#dribbbleSidebar">
          <i class="bi bi-list"></i>
        </button>

        <a class="brand d-flex align-items-center gap-2" href="#">
          <i class="bi bi-cup-hot-fill"></i> CAFETERIA
        </a>
      </div>

      <div class="d-none d-md-flex nav-links-desktop">

        <a class="nav-link-custom <?= $current_url === '/admin-profile' ? 'active' : '' ?>" href="/admin-profile">Dashboard</a>

        <a class="nav-link-custom <?= $current_url === '/admin-home' ? 'active' : '' ?>" href="/admin-home">Home</a>

        <a class="nav-link-custom <?= $current_url === '/products' ? 'active' : '' ?>" href="/products">Products</a>

        <a class="nav-link-custom <?= $current_url === '/admin-users' ? 'active' : '' ?>" href="/admin-users">Users</a>

        <a class="nav-link-custom <?= $current_url === '/admin/manual_order' ? 'active' : '' ?>" href="/admin/manual_order">Manual Order</a>

        <a class="nav-link-custom <?= $current_url === '/admin/checks' ? 'active' : '' ?>" href="/admin/checks">Checks</a>

      </div>

      <!-- ===== اسم الأدمن + صورته + سهم Logout ===== -->
      <div class="d-none d-md-flex align-items-center">
        <?php if (!empty($current_admin_name)): ?>
          <div class="dropdown">
            <button class="btn admin-menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
              <img src="<?= htmlspecialchars($adminAvatarSrc) ?>"
                   class="admin-topbar-img" alt="Admin"
                   onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22><circle cx=%2220%22 cy=%2220%22 r=%2220%22 fill=%22%230a4010%22/><circle cx=%2220%22 cy=%2215%22 r=%227%22 fill=%22%23FBF5DD%22/><path d=%22M5 36c0-9 7-15 15-15s15 6 15 15%22 fill=%22%23FBF5DD%22/></svg>'">
              <span class="admin-topbar-name"><?= htmlspecialchars($current_admin_name) ?></span>
            </button>
            <ul class="dropdown-menu dropdown-menu-end admin-dropdown-menu shadow">
              <li><a class="dropdown-item" href="/admin-profile"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
              <li><hr class="dropdown-divider m-0"></li>
              <li><a class="dropdown-item text-danger" href="/logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
            </ul>
          </div>
        <?php else: ?>
          <a href="/login" class="login-btn">Log in</a>
        <?php endif; ?>
      </div>

    </nav>

  </div>
  <div class="offcanvas offcanvas-start custom-sidebar d-flex flex-column" tabindex="-1" id="dribbbleSidebar">

    <div class="sidebar-header d-flex align-items-center justify-content-between">
      <a class="brand d-flex align-items-center gap-2" href="/">
        <i class="bi bi-cup-hot-fill"></i> CAFETERIA
      </a>
      <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"
        style="filter: invert(21%) sepia(82%) saturate(518%) hue-rotate(74deg) brightness(91%) contrast(97%);"></button>
    </div>

    <div class="offcanvas-body p-3">
      <div class="d-flex flex-column h-100">

        <a href="/admin-home" class="sidebar-link <?= $current_url === '/admin-home' ? 'active' : '' ?>">
          <i class="bi bi-house-door-fill"></i> Home
        </a>

        <a href="/products" class="sidebar-link <?= $current_url === '/products' ? 'active' : '' ?>">
          <i class="bi bi-box-seam-fill"></i> Products
        </a>

        <a href="/admin-users" class="sidebar-link <?= $current_url === '/admin-users' ? 'active' : '' ?>">
          <i class="bi bi-people-fill"></i> Users
        </a>

        <a href="/admin/manual_order" class="sidebar-link <?= $current_url === '/admin/manual_order' ? 'active' : '' ?>">
          <i class="bi bi-cart-plus-fill"></i> Manual Order
        </a>

        <a href="/admin/checks" class="sidebar-link <?= $current_url === '/admin/checks' ? 'active' : '' ?>">
          <i class="bi bi-receipt-cutoff"></i> Checks
        </a>

        <a href="/admin-profile" class="sidebar-link <?= $current_url === '/admin-profile' ? 'active' : '' ?>">
          <i class="bi bi-receipt-cutoff"></i> Dashboard
        </a>

        <!-- admin photo and name from data base + زرار Logout جنبهم -->
        <?php if (!empty($current_admin_name)): ?>
          <div class="sidebar-admin-box">
            <div class="d-flex align-items-center gap-3">
              <img src="<?= htmlspecialchars($adminAvatarSrc) ?>"
                   class="admin-img"
                   alt="Admin"
                   onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 50 50%22><rect width=%2250%22 height=%2250%22 rx=%2210%22 fill=%22%230a4010%22/><circle cx=%2225%22 cy=%2219%22 r=%228%22 fill=%22%23FBF5DD%22/><path d=%22M6 46c0-11 8.5-18 19-18s19 7 19 18%22 fill=%22%23FBF5DD%22/></svg>'">

              <div>
                <div class="admin-name"><?= htmlspecialchars($current_admin_name) ?></div>
                <div class="admin-role">Admin</div>
              </div>
            </div>

            <a href="/logout" class="sidebar-logout-btn" title="Logout">
              <i class="bi bi-box-arrow-right"></i>
            </a>
          </div>
        <?php else: ?>
          <div class="sidebar-admin-box">
            <a href="/login" class="login-btn w-100 text-center">Log in</a>
          </div>
        <?php endif; ?>

      </div>
    </div>
  </div>

  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>