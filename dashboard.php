<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();

// نفس منطق الحماية المستخدم في my-order.php: لازم تسجيل دخول فعلي.
if (!isset($_SESSION['user']['id'])) {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}

// دي صفحة داشبورد اليوزر العادي (Customer) بس. لو الداخل أدمن، لازم يتحول
// فورًا لداشبورد الأدمن الحقيقي (admin-home) بدل ما يشوف واجهة العميل دي.
// ده هو نفس الـ bug اللي كان في login_controller.php لكن هنا كان لازم حماية
// إضافية جوه الصفحة نفسها، لأن أي حد يكتب /dashboard يدويًا في الـ URL
// كان هيوصلها برضه حتى لو أدمن.
$role = trim($_SESSION['user']['role'] ?? '');
if ($role === 'admin') {
    header('Location: ' . $config['base_url'] . 'admin-home');
    exit();
}

$user_id = $_SESSION['user']['id'];
$base    = $config['base_url'] ?? '/';

/**
 * نفس منطق user_avatar_url() المستخدم في home.php و my-order.php - موحّد
 * عشان صورة اليوزر تتبني بنفس الطريقة في كل صفحات المشروع.
 */
function user_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}

$userName      = $_SESSION['user']['name'] ?? 'Guest';
$userEmail     = $_SESSION['user']['email'] ?? ($_SESSION['user']['E-mail'] ?? '');
$userAvatarSrc = user_avatar_url($_SESSION['user']['image'] ?? '', $base);

/**
 * ============================================================
 *  إحصائيات الداشبورد - كلها مقصورة على User_id بتاع اليوزر الحالي
 *  بس (بعكس داشبورد الأدمن اللي بتجيب بيانات كل النظام).
 * ============================================================
 */
$totalOrders = (int) ($db->query(
    "SELECT COUNT(*) AS cnt FROM orders WHERE User_id = :uid",
    ['uid' => $user_id]
)->find()['cnt'] ?? 0);

$statusRows = $db->query(
    "SELECT Status, COUNT(*) AS cnt FROM orders WHERE User_id = :uid GROUP BY Status",
    ['uid' => $user_id]
)->get();
$status_counts = [];
foreach ($statusRows as $row) {
    $status_counts[strtolower($row['Status'])] = (int) $row['cnt'];
}

$totalSpent = (float) ($db->query(
    "SELECT COALESCE(SUM(Total_price), 0) AS total FROM orders WHERE User_id = :uid AND Status != 'cancelled'",
    ['uid' => $user_id]
)->find()['total'] ?? 0);

$totalItems = (int) ($db->query(
    "SELECT COALESCE(SUM(oi.quantity), 0) AS total
     FROM order_items oi
     JOIN orders o ON oi.order_id = o.ID
     WHERE o.User_id = :uid",
    ['uid' => $user_id]
)->find()['total'] ?? 0);

// أكتر منتج طلبه اليوزر (لمسة شخصية بسيطة زي الداشبوردات الجاهزة)
$favoriteItem = $db->query(
    "SELECT p.Name, p.Image, SUM(oi.quantity) AS qty
     FROM order_items oi
     JOIN orders o   ON oi.order_id  = o.ID
     JOIN products p ON oi.product_id = p.ID
     WHERE o.User_id = :uid
     GROUP BY p.ID, p.Name, p.Image
     ORDER BY qty DESC
     LIMIT 1",
    ['uid' => $user_id]
)->find();

// آخر 5 أوردرات بتاعت اليوزر
$recentOrders = $db->query(
    "SELECT o.ID, o.created_at, o.Status, o.Total_price, r.Room_number,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.ID) AS items_count
     FROM orders o
     LEFT JOIN rooms r ON o.Room_id = r.ID
     WHERE o.User_id = :uid
     ORDER BY o.created_at DESC
     LIMIT 5",
    ['uid' => $user_id]
)->get();

$statusMeta = [
    'processing'       => ['label' => 'Processing',      'icon' => 'bi-hourglass-split',    'color' => '#B8860B', 'bg' => 'rgba(184,134,11,0.1)'],
    'out_for_delivery' => ['label' => 'Out for Delivery', 'icon' => 'bi-truck',               'color' => '#2563EB', 'bg' => 'rgba(37,99,235,0.1)'],
    'delivered'        => ['label' => 'Delivered',        'icon' => 'bi-box-seam-fill',       'color' => '#2563EB', 'bg' => 'rgba(37,99,235,0.1)'],
    'completed'        => ['label' => 'Completed',        'icon' => 'bi-check-circle-fill',   'color' => '#0D530E', 'bg' => 'rgba(13,83,14,0.1)'],
    'done'             => ['label' => 'Done',             'icon' => 'bi-check-circle-fill',   'color' => '#0D530E', 'bg' => 'rgba(13,83,14,0.1)'],
    'cancelled'        => ['label' => 'Cancelled',        'icon' => 'bi-x-circle-fill',       'color' => '#DC3545', 'bg' => 'rgba(220,53,69,0.1)'],
];
function status_meta($status, $map)
{
    $key = strtolower($status);
    return $map[$key] ?? ['label' => ucfirst($status), 'icon' => 'bi-info-circle-fill', 'color' => '#666', 'bg' => '#eeeeee'];
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>public/css/home.css">

    <style>
        :root{
            --ink:#0D530E;
            --ink-deep:#083C08;
            --cream:#FBF5DD;
        }
        body{ background-color: var(--cream); font-family:'Poppins',sans-serif; overflow-x:hidden; }
        a{ text-decoration:none !important; }

        /* ========== NAVBAR (نفس تصميم home.php / my-order.php بالظبط) ========== */
        .custom-navbar{
            background-color: var(--ink) !important;
            background: var(--ink) !important;
            border-radius: 20px !important;
            padding: 12px 24px !important;
            border: 1px solid rgba(251, 245, 221, 0.2) !important;
        }
        .menu-toggle-btn{
            background: transparent !important; border: none !important; color: var(--cream) !important;
            font-size: 26px !important; padding: 0 !important; cursor: pointer !important;
            display: flex !important; align-items: center !important; transition: transform 0.2s ease !important;
        }
        .menu-toggle-btn:hover{ transform: scale(1.05) !important; color: #ffffff !important; }
        .brand{ font-weight: 800 !important; font-size: 22px !important; color: var(--cream) !important; text-decoration: none !important; }
        .brand, .brand:focus, .brand:active, .brand:focus-visible{ outline: none !important; box-shadow: none !important; text-decoration: none !important; }
        .nav-links-desktop{ display: flex !important; align-items: center !important; gap: 10px !important; }
        .nav-link-custom{
            text-decoration: none !important; color: rgba(251, 245, 221, 0.7) !important; font-weight: 700 !important;
            font-size: 15px !important; position: relative !important; padding: 8px 16px !important; transition: color 0.3s ease !important;
        }
        .nav-link-custom:hover, .nav-link-custom.active{ color: var(--cream) !important; }
        .nav-link-custom.active::after{
            content: '' !important; position: absolute !important; bottom: -4px !important; left: 16px !important; right: 16px !important;
            height: 3px !important; background-color: var(--cream) !important; border-radius: 10px !important;
        }
        .user-menu-btn{
            background: rgba(251, 245, 221, 0.12) !important; border: 1px solid rgba(251, 245, 221, 0.25) !important;
            border-radius: 30px !important; padding: 6px 14px 6px 6px !important; color: var(--cream) !important;
            display: flex !important; align-items: center !important; gap: 10px !important; transition: background 0.2s ease !important;
        }
        .user-menu-btn:hover, .user-menu-btn:focus{ background: rgba(251, 245, 221, 0.22) !important; color: var(--cream) !important; }
        .user-menu-btn::after{ filter: invert(93%) sepia(9%) saturate(454%) hue-rotate(2deg) brightness(103%) contrast(96%) !important; }
        .user-topbar-img{ width: 34px !important; height: 34px !important; object-fit: cover !important; border-radius: 50% !important; border: 2px solid var(--cream) !important; }
        .user-topbar-name{ font-weight: 700 !important; font-size: 14px !important; }
        .user-dropdown-menu{ border-radius: 14px !important; border: none !important; overflow: hidden !important; margin-top: 10px !important; }
        .user-dropdown-menu .dropdown-item{ padding: 10px 18px !important; font-weight: 600 !important; }
        .user-dropdown-menu .dropdown-item:active{ background-color: var(--ink) !important; }

        /* ========== SIDEBAR ========== */
        .custom-sidebar{ background-color: var(--cream) !important; background: var(--cream) !important; border-right: 2px solid rgba(48, 109, 41, 0.15) !important; width: 300px !important; }
        .sidebar-header{ border-bottom: 1px solid rgba(48, 109, 41, 0.1) !important; padding: 20px !important; }
        .custom-sidebar .brand{ color: var(--ink) !important; }
        .sidebar-link{
            display: flex !important; align-items: center !important; gap: 15px !important; text-decoration: none !important;
            color: var(--ink) !important; font-weight: 700 !important; font-size: 16px !important; padding: 14px 20px !important;
            border-radius: 12px !important; margin-bottom: 8px !important; transition: all 0.2s ease !important;
        }
        .sidebar-link:hover, .sidebar-link.active{ background-color: var(--ink) !important; background: var(--ink) !important; color: var(--cream) !important; }
        .sidebar-admin-box{ margin-top: auto !important; border-top: 1px solid rgba(48, 109, 41, 0.1) !important; padding-top: 20px !important; display: flex !important; align-items: center !important; justify-content: space-between !important; }
        .admin-img{ width: 50px !important; height: 50px !important; object-fit: cover !important; border-radius: 10px !important; border: 2px solid var(--ink) !important; }
        .admin-name{ font-size: 15px !important; font-weight: 700 !important; color: var(--ink) !important; }
        .admin-role{ font-size: 12px !important; color: gray !important; }
        .sidebar-logout-btn{
            width: 38px !important; height: 38px !important; border-radius: 50% !important; background: rgba(220, 53, 69, 0.1) !important;
            color: #dc3545 !important; display: flex !important; align-items: center !important; justify-content: center !important;
            font-size: 16px !important; transition: all 0.2s ease !important; flex-shrink: 0 !important;
        }
        .sidebar-logout-btn:hover{ background: #dc3545 !important; color: #fff !important; }

        @media (max-width: 991px){ .nav-links-desktop{ display: none !important; } }

        /* ===== محتوى الداشبورد - نفس استايل داشبورد الأدمن (admin-dashboard) ===== */
        .dash-wrap{ width:88%; max-width:1100px; margin:10px auto 60px; }

        .dash-hero {
            background: linear-gradient(135deg, var(--ink) 0%, #14711a 100%);
            border-radius: 20px;
            padding: 36px;
            color: var(--cream);
            display: flex;
            align-items: center;
            justify-content: space-between;
            flex-wrap: wrap;
            gap: 20px;
            box-shadow: 0 10px 30px rgba(13,83,14,0.18);
            margin: 20px 0 26px;
        }
        .dash-hero h1{ font-size: 30px; font-weight: 800; margin: 0 0 6px; }
        .dash-hero p{ margin: 0; opacity: 0.85; font-size: 15px; }

        .dash-hero-avatar {
            display: flex;
            align-items: center;
            gap: 14px;
            background: rgba(251,245,221,0.12);
            border: 1px solid rgba(251,245,221,0.25);
            padding: 10px 18px 10px 10px;
            border-radius: 40px;
        }
        .dash-hero-avatar img {
            width: 54px;
            height: 54px;
            border-radius: 50%;
            object-fit: cover;
            border: 2px solid var(--cream);
        }
        .dash-hero-avatar .name{ font-weight: 700; font-size: 16px; }
        .dash-hero-avatar .role{ font-size: 12px; opacity: 0.8; }

        /* ===== Profile Card (زي profile-card بتاع admin) ===== */
        .profile-card {
            background: #fff;
            border-radius: 18px;
            padding: 28px;
            box-shadow: 0 4px 18px rgba(0,0,0,0.05);
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 24px;
            flex-wrap: wrap;
            margin-bottom: 26px;
        }
        .profile-card-left{ display: flex; align-items: center; gap: 24px; flex-wrap: wrap; }
        .profile-card img{
            width: 90px; height: 90px; border-radius: 50%; object-fit: cover; border: 3px solid var(--ink);
        }
        .profile-info-row{ display: flex; align-items: center; gap: 8px; color: #444; font-size: 14.5px; margin-top: 6px; }
        .profile-info-row i{ color: var(--ink); }
        .customer-badge{
            background: #FFC107; color: #664d03; font-weight: 700; font-size: 12px; padding: 4px 12px; border-radius: 20px;
        }
        .edit-profile-btn{
            background: var(--ink); color: var(--cream) !important; font-weight: 700; font-size: 14px; border: none;
            border-radius: 12px; padding: 10px 22px; display: inline-flex; align-items: center; gap: 8px;
            transition: all 0.2s ease; text-decoration: none !important;
        }
        .edit-profile-btn:hover{ background: #14711a; transform: translateY(-1px); box-shadow: 0 6px 16px rgba(13,83,14,0.2); }

        .stat-card{
            background: #fff; border-radius: 16px; padding: 20px 22px; display: flex; align-items: center; gap: 16px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.04); height: 100%;
        }
        .stat-icon{
            width: 52px; height: 52px; border-radius: 14px; display: flex; align-items: center; justify-content: center;
            font-size: 22px; flex-shrink: 0;
        }
        .stat-value{ font-size: 24px; font-weight: 800; color: #222; line-height: 1.1; }
        .stat-label{ font-size: 13px; color: #888; font-weight: 600; }

        .section-title{ font-weight: 800; color: var(--ink); font-size: 20px; margin-bottom: 18px; }

        .status-pill-card{
            background: #fff; border-radius: 14px; padding: 16px 18px; display: flex; align-items: center; gap: 12px;
            box-shadow: 0 3px 10px rgba(0,0,0,0.04);
        }
        .status-pill-icon{
            width: 40px; height: 40px; border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 17px; flex-shrink: 0;
        }

        .favorite-card{
            background: #fff; border-radius: 16px; padding: 18px 20px; display: flex; align-items: center; gap: 16px;
            box-shadow: 0 4px 14px rgba(0,0,0,0.04); margin-bottom: 26px;
        }
        .favorite-card img{ width: 64px; height: 64px; border-radius: 12px; object-fit: cover; border: 2px solid var(--ink); flex-shrink: 0; }
        .favorite-card .fav-label{ font-size: 12px; color: #B8860B; font-weight: 800; text-transform: uppercase; letter-spacing: 0.4px; }
        .favorite-card .fav-name{ font-size: 17px; font-weight: 800; color: var(--ink-deep); }
        .favorite-card .fav-sub{ font-size: 13px; color: #888; font-weight: 600; }

        .recent-orders-card{ background: #fff; border-radius: 18px; padding: 24px; box-shadow: 0 4px 18px rgba(0,0,0,0.05); margin-bottom: 26px; }
        .recent-orders-card table{ width: 100%; border-collapse: collapse; }
        .recent-orders-card thead th{
            text-align: left; font-size: 12.5px; text-transform: uppercase; letter-spacing: 0.4px; color: #999;
            font-weight: 700; padding: 10px 12px; border-bottom: 2px solid #f1f1f1;
        }
        .recent-orders-card tbody td{
            padding: 14px 12px; font-size: 14px; color: #333; border-bottom: 1px solid #f4f4f4; vertical-align: middle;
        }
        .recent-orders-card tbody tr:hover{ background: var(--cream); }
        .order-status-badge{ padding: 5px 12px; border-radius: 20px; font-size: 12px; font-weight: 700; display: inline-block; }

        .quick-action-card{
            background: #fff; border-radius: 16px; padding: 26px 16px; text-align: center;
            box-shadow: 0 4px 14px rgba(0,0,0,0.04); transition: all 0.2s ease; display: block; color: #333 !important;
        }
        .quick-action-card:hover{ transform: translateY(-4px); box-shadow: 0 10px 24px rgba(13,83,14,0.15); color: var(--ink) !important; }
        .quick-action-card i{ font-size: 26px; color: var(--ink); margin-bottom: 10px; display: inline-block; }
        .quick-action-card span{ display: block; font-weight: 700; font-size: 14px; }

        @media (max-width: 767px){
            .dash-hero{ padding: 24px; }
            .dash-hero h1{ font-size: 24px; }
            .profile-card{ justify-content: center; text-align: center; }
            .profile-card-left{ justify-content: center; }
        }
        @media (max-width: 576px){
            .dash-wrap{ width:94%; }
        }
    </style>
</head>
<body>

<div class="container py-4">
    <nav class="custom-navbar shadow-sm d-flex align-items-center justify-content-between">

        <div class="d-flex align-items-center gap-3">
            <button class="menu-toggle-btn" type="button" data-bs-toggle="offcanvas" data-bs-target="#userSidebar">
                <i class="bi bi-list"></i>
            </button>
            <a class="brand d-flex align-items-center gap-2" href="<?= $base ?>home">
                <i class="bi bi-cup-hot-fill"></i> CAFETERIA
            </a>
        </div>

        <div class="d-none d-md-flex nav-links-desktop">
            <a class="nav-link-custom" href="<?= $base ?>home">Home</a>
            <a class="nav-link-custom" href="<?= $base ?>my-order">My Orders</a>
            <a class="nav-link-custom active" href="<?= $base ?>dashboard">Dashboard</a>
        </div>

        <div class="d-none d-md-flex align-items-center">
            <div class="dropdown">
                <button class="btn user-menu-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                    <img src="<?= htmlspecialchars($userAvatarSrc) ?>"
                         class="user-topbar-img" alt="User"
                         onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 40 40%22><circle cx=%2220%22 cy=%2220%22 r=%2220%22 fill=%22%230a4010%22/><circle cx=%2220%22 cy=%2215%22 r=%227%22 fill=%22%23FBF5DD%22/><path d=%22M5 36c0-9 7-15 15-15s15 6 15 15%22 fill=%22%23FBF5DD%22/></svg>'">
                    <span class="user-topbar-name"><?= htmlspecialchars($userName) ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end user-dropdown-menu shadow">
                    <li><a class="dropdown-item" href="<?= $base ?>dashboard"><i class="bi bi-speedometer2 me-2"></i>Dashboard</a></li>
                    <li><a class="dropdown-item" href="<?= $base ?>my-order"><i class="bi bi-bag-check me-2"></i>My Orders</a></li>
                    <li><hr class="dropdown-divider m-0"></li>
                    <li><a class="dropdown-item text-danger" href="<?= $base ?>logout"><i class="bi bi-box-arrow-right me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>

    </nav>
</div>

<div class="offcanvas offcanvas-start custom-sidebar d-flex flex-column" tabindex="-1" id="userSidebar">
    <div class="sidebar-header d-flex align-items-center justify-content-between">
        <a class="brand d-flex align-items-center gap-2" href="<?= $base ?>home">
            <i class="bi bi-cup-hot-fill"></i> CAFETERIA
        </a>
        <button type="button" class="btn-close" data-bs-dismiss="offcanvas" aria-label="Close"
                style="filter: invert(21%) sepia(82%) saturate(518%) hue-rotate(74deg) brightness(91%) contrast(97%);"></button>
    </div>

    <div class="offcanvas-body p-3">
        <div class="d-flex flex-column h-100">
            <a href="<?= $base ?>home" class="sidebar-link">
                <i class="bi bi-house-door-fill"></i> Home
            </a>
            <a href="<?= $base ?>my-order" class="sidebar-link">
                <i class="bi bi-bag-check-fill"></i> My Orders
            </a>
            <a href="<?= $base ?>dashboard" class="sidebar-link active">
                <i class="bi bi-speedometer2"></i> Dashboard
            </a>

            <div class="sidebar-admin-box">
                <div class="d-flex align-items-center gap-3">
                    <img src="<?= htmlspecialchars($userAvatarSrc) ?>"
                         class="admin-img" alt="User"
                         onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 50 50%22><rect width=%2250%22 height=%2250%22 rx=%2210%22 fill=%22%230a4010%22/><circle cx=%2225%22 cy=%2219%22 r=%228%22 fill=%22%23FBF5DD%22/><path d=%22M6 46c0-11 8.5-18 19-18s19 7 19 18%22 fill=%22%23FBF5DD%22/></svg>'">
                    <div>
                        <div class="admin-name"><?= htmlspecialchars($userName) ?></div>
                        <div class="admin-role">Customer</div>
                    </div>
                </div>
                <a href="<?= $base ?>logout" class="sidebar-logout-btn" title="Logout">
                    <i class="bi bi-box-arrow-right"></i>
                </a>
            </div>
        </div>
    </div>
</div>

<div class="dash-wrap">


    <!-- ===== Profile Detail (زي admin-dashboard) ===== -->
    <div class="profile-card">
        <div class="profile-card-left">
            <img src="<?= htmlspecialchars($userAvatarSrc) ?>" alt="User"
                 onerror="this.onerror=null;this.src='data:image/svg+xml;utf8,<svg xmlns=%22http://www.w3.org/2000/svg%22 viewBox=%220 0 90 90%22><circle cx=%2245%22 cy=%2245%22 r=%2245%22 fill=%22%23EFE6C8%22/><circle cx=%2245%22 cy=%2236%22 r=%2215%22 fill=%22%230D530E%22/><path d=%22M10 80c0-19 15-30 35-30s35 11 35 30%22 fill=%22%230D530E%22/></svg>'">
            <div>
                <div class="d-flex align-items-center gap-2 mb-1">
                    <h4 class="fw-bold mb-0" style="color:var(--ink);"><?= htmlspecialchars($userName) ?></h4>
                    <span class="customer-badge">Customer</span>
                </div>
                <?php if (!empty($userEmail)): ?>
                    <div class="profile-info-row"><i class="bi bi-envelope-fill"></i> <?= htmlspecialchars($userEmail) ?></div>
                <?php endif; ?>
            </div>
        </div>
       
    </div>

    <!-- ===== Overview Stats ===== -->
    <div class="row g-3 mb-4">
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(37,99,235,0.12); color:#2563EB;"><i class="bi bi-receipt"></i></div>
                <div>
                    <div class="stat-value"><?= $totalOrders ?></div>
                    <div class="stat-label">Total Orders</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(184,134,11,0.15); color:#B8860B;"><i class="bi bi-hourglass-split"></i></div>
                <div>
                    <div class="stat-value"><?= (int) ($status_counts['processing'] ?? 0) ?></div>
                    <div class="stat-label">Pending Orders</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(13,83,14,0.12); color:#0D530E;"><i class="bi bi-cash-coin"></i></div>
                <div>
                    <div class="stat-value"><?= number_format($totalSpent, 2) ?></div>
                    <div class="stat-label">Total Spent (EGP)</div>
                </div>
            </div>
        </div>
        <div class="col-6 col-lg-3">
            <div class="stat-card">
                <div class="stat-icon" style="background:rgba(220,53,69,0.12); color:#DC3545;"><i class="bi bi-cup-hot-fill"></i></div>
                <div>
                    <div class="stat-value"><?= $totalItems ?></div>
                    <div class="stat-label">Items Ordered</div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===== Orders Breakdown ===== -->
    <div class="section-title">Orders Breakdown</div>
    <div class="row g-3 mb-4">
        <?php if (empty($status_counts)): ?>
            <div class="col-12"><p class="text-muted mb-0">No orders yet.</p></div>
        <?php else: ?>
            <?php foreach ($status_counts as $statusKey => $cnt): $meta = status_meta($statusKey, $statusMeta); ?>
                <div class="col-6 col-lg-3">
                    <div class="status-pill-card">
                        <div class="status-pill-icon" style="background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>;">
                            <i class="bi <?= $meta['icon'] ?>"></i>
                        </div>
                        <div>
                            <div class="stat-value" style="font-size:20px;"><?= $cnt ?></div>
                            <div class="stat-label"><?= htmlspecialchars($meta['label']) ?></div>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
        <?php endif; ?>
    </div>

    <!-- ===== Favorite Item ===== -->
    <?php if ($favoriteItem): ?>
        <div class="favorite-card">
            <img src="<?= $base . htmlspecialchars($favoriteItem['Image']) ?>" alt="<?= htmlspecialchars($favoriteItem['Name']) ?>"
                 onerror="this.onerror=null;this.src='<?= $base ?>public/img/default_product.svg';">
            <div>
                <div class="fav-label">Your Favorite</div>
                <div class="fav-name"><?= htmlspecialchars($favoriteItem['Name']) ?></div>
                <div class="fav-sub">Ordered <?= (int) $favoriteItem['qty'] ?> time<?= ((int) $favoriteItem['qty'] === 1) ? '' : 's' ?> so far</div>
            </div>
        </div>
    <?php endif; ?>

    <!-- ===== Recent Orders ===== -->
    <div class="recent-orders-card">
        <div class="d-flex align-items-center justify-content-between mb-3">
            <div class="section-title mb-0">Recent Orders</div>
            <a href="<?= $base ?>my-order" class="fw-bold text-decoration-none" style="color:var(--ink);">View all <i class="bi bi-arrow-right"></i></a>
        </div>

        <?php if (empty($recentOrders)): ?>
            <p class="text-muted mb-0">No orders yet — <a href="<?= $base ?>home" style="color:var(--ink); font-weight:700;">browse the menu</a> to place your first order.</p>
        <?php else: ?>
            <div class="table-responsive">
                <table>
                    <thead>
                        <tr>
                            <th>#</th>
                            <th>Room</th>
                            <th>Items</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Date</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recentOrders as $order): ?>
                            <?php $meta = status_meta($order['Status'], $statusMeta); ?>
                            <tr>
                                <td>#<?= (int) $order['ID'] ?></td>
                                <td><?= htmlspecialchars($order['Room_number'] ?? 'N/A') ?></td>
                                <td><?= (int) $order['items_count'] ?> item<?= ((int) $order['items_count'] === 1) ? '' : 's' ?></td>
                                <td class="fw-bold"><?= number_format((float) $order['Total_price'], 2) ?> EGP</td>
                                <td>
                                    <span class="order-status-badge" style="background:<?= $meta['bg'] ?>; color:<?= $meta['color'] ?>;">
                                        <?= htmlspecialchars($meta['label']) ?>
                                    </span>
                                </td>
                                <td class="text-muted"><?= date('M d, Y - h:i A', strtotime($order['created_at'])) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        <?php endif; ?>
    </div>

    <!-- ===== Quick Actions ===== -->
    <div class="section-title">Quick Actions</div>
    <div class="row g-3">
        <div class="col-6 col-lg-4">
            <a href="<?= $base ?>home" class="quick-action-card">
                <i class="bi bi-bag-plus-fill"></i>
                <span>Browse Menu</span>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="<?= $base ?>my-order" class="quick-action-card">
                <i class="bi bi-bag-check-fill"></i>
                <span>My Orders</span>
            </a>
        </div>
        <div class="col-6 col-lg-4">
            <a href="<?= $base ?>logout" class="quick-action-card">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </div>
    </div>

</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>