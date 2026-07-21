<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }

require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();

// كان الكود القديم بيحط user_id = 1 كـ default لو مفيش حد مسجل دخول،
// يعني أي زائر يقدر يشوف/يلغي طلبات يوزر رقم 1! دلوقتي بيتطلب تسجيل دخول فعلي.
if (!isset($_SESSION['user']['id'])) {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}
$user_id = $_SESSION['user']['id'];
$base    = $config['base_url'] ?? '/';

if (isset($_GET['cancel_id'])) {
    $cancel_id = (int) $_GET['cancel_id'];

    $order = $db->query(
        "SELECT ID FROM orders WHERE ID = :id AND User_id = :uid AND Status = 'processing'",
        ['id' => $cancel_id, 'uid' => $user_id]
    )->find();

    if ($order) {
        $db->query("DELETE FROM order_items WHERE order_id = :id", ['id' => $cancel_id]);
        $db->query("DELETE FROM orders WHERE ID = :id", ['id' => $cancel_id]);
        echo "<script>alert('Order cancelled successfully.'); window.location.href=" . json_encode($base . 'my-order') . ";</script>";
        exit();
    }
}

// ضفنا o.Notes هنا عشان تبان ملاحظات اليوزر بتاعت كل أوردر في صفحة My Orders.
$rows = $db->query(
    "SELECT o.ID AS order_id, o.created_at, o.Status AS status, o.Room_id, r.Room_number,
            o.Total_price, o.Notes, p.Name AS product_name, p.Price AS product_price, p.Image, oi.quantity
     FROM orders o
     JOIN order_items oi ON o.ID = oi.order_id
     JOIN products p     ON oi.product_id = p.ID
     LEFT JOIN rooms r   ON o.Room_id = r.ID
     WHERE o.User_id = :uid
     ORDER BY o.created_at DESC",
    ['uid' => $user_id]
)->get();

$orders = [];
foreach ($rows as $row) {
    $oid = $row['order_id'];
    if (!isset($orders[$oid])) {
        $orders[$oid] = [
            'order_date'  => $row['created_at'],
            'status'      => $row['status'],
            'room_no'     => $row['Room_number'],
            'total_price' => $row['Total_price'],
            'notes'       => $row['Notes'] ?? '',
            'items'       => [],
        ];
    }
    $orders[$oid]['items'][] = [
        'name'     => $row['product_name'],
        'price'    => $row['product_price'],
        'image'    => $row['Image'],
        'quantity' => $row['quantity'],
    ];
}

// خرائط صغيرة للألوان والأيقونات بتاعة كل حالة، عشان الـ badge يبقى واضح ومفهوم بصريًا
$statusMap = [
    'processing' => ['label' => 'Processing', 'icon' => 'fa-clock',        'class' => 'status-processing'],
    'completed'  => ['label' => 'Completed',  'icon' => 'fa-circle-check', 'class' => 'status-completed'],
    'delivered'  => ['label' => 'Delivered',  'icon' => 'fa-box-open',     'class' => 'status-delivered'],
    'cancelled'  => ['label' => 'Cancelled',  'icon' => 'fa-circle-xmark', 'class' => 'status-cancelled'],
];
function status_meta($status, $map) {
    $key = strtolower($status);
    return $map[$key] ?? ['label' => ucfirst($status), 'icon' => 'fa-circle-info', 'class' => 'status-default'];
}

// نفس منطق user_avatar_url() بتاع home.php - موحّد عشان صورة اليوزر تتبني
// بنفس الطريقة في كل الصفحات (بتنضف الـ backslash وبتحط الـ base url صح).
function user_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}
$userName      = $_SESSION['user']['name'] ?? 'Guest';
$userAvatarSrc = user_avatar_url($_SESSION['user']['image'] ?? '', $base);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Orders</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700;800&family=Space+Mono:wght@400;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="<?= $base ?>public/css/home.css">

    <style>
        :root{
            --ink:#0D530E;
            --ink-deep:#083C08;
            --cream:#FBF5DD;
            --card:#FFFFFF;
            --gold:#D9A441;
            --muted:#7A7C6E;
            --line:#E7E0C9;
            --danger:#C1443A;
            --blue:#3167A6;
        }
        body{ background-color: var(--cream); font-family:'Poppins',sans-serif; overflow-x:hidden; }
        a{ text-decoration:none !important; }

        /* ========== NAVBAR (نفس تصميم home.php بالظبط عشان الصفحتين يبانوا واحد) ========== */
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

        /* ========== SIDEBAR (offcanvas بنفس ستايل home.php) ========== */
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

        /* ===== محتوى صفحة الأوردرات ===== */
        .orders-wrap{ width:88%; max-width:980px; margin:10px auto 60px; }

        .orders-head{ display:flex; align-items:flex-end; justify-content:space-between; gap:16px; margin:20px 0 26px; padding-bottom:18px; border-bottom:1px solid var(--line); flex-wrap:wrap; }
        .orders-head h2{ color:var(--ink-deep); font-weight:800; font-size:1.9rem; margin:0; letter-spacing:-0.5px; }
        .orders-head p{ color:var(--muted); margin:4px 0 0; font-size:.92rem; }
        .orders-count{ background:var(--ink); color:#fff; font-weight:600; font-size:.8rem; padding:6px 14px; border-radius:100px; white-space:nowrap; }

        /* ===== بطاقة الطلب على شكل "تيكت" خدمة غرف ===== */
        .ticket{
            background:var(--card); border-radius:16px; box-shadow:0 10px 30px rgba(13,83,14,0.07);
            margin-bottom:26px; overflow:hidden; border:1px solid var(--line);
            transition:transform .18s ease, box-shadow .18s ease;
        }
        .ticket:hover{ transform:translateY(-2px); box-shadow:0 16px 34px rgba(13,83,14,0.12); }

        .ticket-top{
            display:flex; align-items:center; justify-content:space-between; gap:14px; padding:18px 24px; flex-wrap:wrap;
            background:linear-gradient(135deg, var(--ink) 0%, var(--ink-deep) 100%); color:#fff;
        }
        .ticket-order-id{ font-family:'Space Mono',monospace; font-size:.78rem; opacity:.75; letter-spacing:.5px; }
        .ticket-meta{ display:flex; align-items:center; gap:22px; flex-wrap:wrap; }
        .ticket-meta .meta-item{ font-size:.85rem; display:flex; align-items:center; gap:7px; opacity:.95; }
        .ticket-meta i{ opacity:.8; }

        .status-pill{ display:inline-flex; align-items:center; gap:7px; padding:7px 14px; border-radius:100px; font-size:.78rem; font-weight:700; letter-spacing:.2px; }
        .status-pill i{ font-size:.72rem; }
        .status-processing{ background:#FCEBC7; color:#8A5A00; }
        .status-completed{ background:#DCF3DC; color:#0D530E; }
        .status-delivered{ background:#DCE8FB; color:var(--blue); }
        .status-cancelled{ background:#FBE1DE; color:var(--danger); }
        .status-default{ background:#EEEEEE; color:#555; }

        .ticket-body{ padding:20px 24px 6px; }
        .items-row{ display:flex; flex-wrap:wrap; gap:12px; }

        .item-chip{
            display:flex; align-items:center; gap:10px; background:#FBF8EE; border:1px solid var(--line);
            border-radius:12px; padding:8px 12px 8px 8px; min-width:190px;
            transition:transform .15s ease, border-color .15s ease, box-shadow .15s ease;
        }
        .item-chip:hover{ transform:translateY(-2px); border-color:var(--gold); box-shadow:0 6px 14px rgba(217,164,65,0.18); }
        .item-chip img{ width:42px; height:42px; object-fit:cover; border-radius:8px; flex-shrink:0; }
        .item-chip .item-info{ line-height:1.25; }
        .item-chip .item-name{ font-size:.85rem; font-weight:600; color:#333; }
        .item-chip .item-sub{ font-size:.75rem; color:var(--muted); }

        /* ===== ملاحظات الأوردر (Notes) ===== */
        .ticket-notes{
            display:flex; align-items:flex-start; gap:9px;
            background:#FFF8E1; border:1px solid #F0DFA0; border-radius:12px;
            padding:10px 14px; margin-top:14px; font-size:.83rem; font-weight:600;
            color:#7A5B00; line-height:1.5;
        }
        .ticket-notes i{ color:var(--gold); margin-top:2px; flex-shrink:0; }

        .perforation{ position:relative; height:0; margin:22px 0 0; border-top:2px dashed var(--line); }
        .perforation::before, .perforation::after{ content:""; position:absolute; top:-11px; width:22px; height:22px; background:var(--cream); border-radius:50%; }
        .perforation::before{ left:-33px; }
        .perforation::after{ right:-33px; }

        .ticket-bottom{ display:flex; align-items:center; justify-content:space-between; gap:16px; padding:16px 24px 22px; flex-wrap:wrap; }
        .total-box .total-label{ font-family:'Poppins',sans-serif; font-size:.72rem; font-weight:600; text-transform:uppercase; letter-spacing:1px; color:var(--muted); }
        .total-box .total-value{
            font-family:'Poppins',sans-serif; font-size:1.55rem; font-weight:800; color:var(--ink-deep);
            letter-spacing:-0.3px; font-variant-numeric: tabular-nums; display:flex; align-items:baseline; gap:6px;
        }
        .total-box .total-currency{ font-size:.68rem; font-weight:700; letter-spacing:.5px; text-transform:uppercase; color:var(--gold); }

        .btn-cancel-order{ background:#fff; border:1.5px solid var(--danger); color:var(--danger); font-weight:600; font-size:.85rem; padding:8px 18px; border-radius:10px; transition:.15s ease; }
        .btn-cancel-order:hover{ background:var(--danger); color:#fff; }
        .btn-locked{ background:#F2F2ED; border:1.5px solid var(--line); color:var(--muted); font-weight:600; font-size:.85rem; padding:8px 18px; border-radius:10px; }

        .empty-state{ background:var(--card); border-radius:16px; border:1px dashed var(--line); text-align:center; padding:70px 30px; color:var(--muted); }
        .empty-state i{ font-size:2.6rem; color:var(--gold); margin-bottom:14px; }
        .empty-state h5{ color:var(--ink-deep); font-weight:700; margin-bottom:6px; }
        .empty-state a{ display:inline-block; margin-top:18px; background:var(--ink); color:#fff; padding:10px 26px; border-radius:100px; font-weight:600; font-size:.9rem; text-decoration:none; }
        .empty-state a:hover{ background:var(--ink-deep); }

        @media (max-width: 576px){
            .orders-wrap{ width:94%; }
            .perforation::before, .perforation::after{ display:none; }
            .ticket-top{ padding:16px 18px; }
            .ticket-body{ padding:16px 18px 4px; }
            .ticket-bottom{ padding:14px 18px 18px; }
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
            <a class="nav-link-custom active" href="<?= $base ?>my-order">My Orders</a>
            <a class="nav-link-custom" href="<?= $base ?>dashboard">Dashboard</a>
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
            <a href="<?= $base ?>my-order" class="sidebar-link active">
                <i class="bi bi-bag-check-fill"></i> My Orders
            </a>

            <a href="<?= $base ?>dashboard" class="sidebar-link">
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

<div class="orders-wrap">
    <div class="orders-head">
        <div>
            <h2>My Orders</h2>
            <p>Everything you've ordered to your room, in one place.</p>
        </div>
        <?php if (!empty($orders)): ?>
            <span class="orders-count"><?= count($orders) ?> order<?= count($orders) === 1 ? '' : 's' ?></span>
        <?php endif; ?>
    </div>

    <?php if (empty($orders)): ?>
        <div class="empty-state">
            <i class="fa-solid fa-receipt"></i>
            <h5>No orders yet</h5>
            <div>Once you order something to your room, it'll show up here.</div>
            <a href="<?= $base ?>home"><i class="fa-solid fa-bag-shopping me-1"></i> Browse the menu</a>
        </div>
    <?php else: ?>
        <?php foreach ($orders as $order_id => $info):
            $meta = status_meta($info['status'], $statusMap);
            $itemCount = array_sum(array_column($info['items'], 'quantity'));
        ?>
            <div class="ticket">
                <div class="ticket-top">
                    <div class="ticket-meta">
                        <span class="ticket-order-id">ORDER #<?= str_pad($order_id, 5, '0', STR_PAD_LEFT) ?></span>
                        <span class="meta-item"><i class="fa-regular fa-calendar"></i> <?= htmlspecialchars($info['order_date']) ?></span>
                        <span class="meta-item"><i class="fa-solid fa-door-open"></i> Room <?= htmlspecialchars($info['room_no'] ?? 'N/A') ?></span>
                    </div>
                    <span class="status-pill <?= $meta['class'] ?>"><i class="fa-solid <?= $meta['icon'] ?>"></i> <?= $meta['label'] ?></span>
                </div>

                <div class="ticket-body">
                    <div class="items-row">
                        <?php foreach ($info['items'] as $item): ?>
                            <div class="item-chip">
                                <img src="<?= $base . htmlspecialchars($item['image']) ?>" alt="<?= htmlspecialchars($item['name']) ?>">
                                <div class="item-info">
                                    <div class="item-name"><?= htmlspecialchars($item['name']) ?></div>
                                    <div class="item-sub">x<?= (int) $item['quantity'] ?> &middot; <?= htmlspecialchars($item['price']) ?> EGP</div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>

                    <?php if (!empty($info['notes'])): ?>
                        <div class="ticket-notes">
                            <i class="fa-solid fa-note-sticky"></i>
                            <span><?= nl2br(htmlspecialchars($info['notes'])) ?></span>
                        </div>
                    <?php endif; ?>

                    <div class="perforation"></div>
                </div>

                <div class="ticket-bottom">
                    <div class="total-box">
                        <div class="total-label"><?= $itemCount ?> item<?= $itemCount === 1 ? '' : 's' ?> &middot; Total</div>
                        <div class="total-value"><?= number_format((float) $info['total_price'], 2) ?><span class="total-currency">EGP</span></div>
                    </div>

                    <?php if ($info['status'] === 'processing'): ?>
                        <a href="<?= $base ?>my-order?cancel_id=<?= $order_id ?>"
                           class="btn-cancel-order"
                           onclick="return confirm('Cancel this order?');">
                            <i class="fa-solid fa-xmark me-1"></i> Cancel order
                        </a>
                    <?php else: ?>
                        <button class="btn-locked" disabled><i class="fa-solid fa-lock me-1"></i> Locked</button>
                    <?php endif; ?>
                </div>
            </div>
        <?php endforeach; ?>
    <?php endif; ?>
</div>
<?php
include BASE_PATH . 'partions/footer.php';?>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>