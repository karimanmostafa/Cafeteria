<?php
// دلوقتي الصفحة دي متاحة للزوار كمان (من غير تسجيل دخول)، عشان الـ '/'
// بقت بتوجه هنا مباشرة. لو الزائر مش مسجل دخول، الناف بار هيعرضله
// زرار "Login" بدل صورة/اسم اليوزر، ولو حاول يأكد أوردر (POST) هيتوجه
// لصفحة اللوجن.
$isLoggedIn = isset($_SESSION['user']['id']);
$user_id    = $isLoggedIn ? $_SESSION['user']['id'] : null;

$base = $config['base_url'] ?? '/';

$formError   = null;
$formSuccess = null;

/**
 * ============================================================
 *  معالجة تأكيد الأوردر (POST) - ده اللي كان ناقص خالص.
 *  الفورم بيبعت: room_id, notes, cart_data (JSON من الـ JS بالشكل
 *  [{"id":1,"qty":2}, {"id":3,"qty":1}, ...]) و total_price (بنتجاهله
 *  ومش بنثق فيه، وبنحسب الإجمالي من السيرفر عشان محدش يقدر يلاعب
 *  في السعر من الـ dev tools).
 * ============================================================
 */
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['cart_data'])) {

    // لو حد مش مسجل دخول حاول يأكد أوردر، نوديه يسجل دخول الأول
    // بدل ما نخليه يكمل ويحصل خطأ لأن $user_id فاضي.
    if (!$isLoggedIn) {
        header('Location: ' . $base . 'login');
        exit();
    }

    $room_id  = (int) ($_POST['room_id'] ?? 0);
    $notes    = trim($_POST['notes'] ?? '');
    $rawCart  = json_decode($_POST['cart_data'] ?? '[]', true);

    if ($room_id <= 0) {
        $formError = 'من فضلك اختار رقم الغرفة.';
    } elseif (!is_array($rawCart) || empty($rawCart)) {
        $formError = 'السلة فاضية، ضيف منتج واحد على الأقل.';
    } else {
        // تأكيد إن الغرفة فعلاً موجودة
        $roomExists = $db->query("SELECT ID FROM rooms WHERE ID = :id", ['id' => $room_id])->find();
        if (!$roomExists) {
            $formError = 'رقم الغرفة اللي اخترته مش موجود.';
        } else {
            // بنعيد بناء العناصر والسعر من قاعدة البيانات نفسها، مش من اللي جاي من العميل
            $validItems = [];
            $total = 0;

            foreach ($rawCart as $line) {
                $pid = (int) ($line['id'] ?? $line['product_id'] ?? 0);
                $qty = (int) ($line['qty'] ?? $line['quantity'] ?? 0);
                if ($pid <= 0 || $qty <= 0) continue;

                $product = $db->query(
                    "SELECT ID, Price FROM products WHERE ID = :id AND Is_available = 1",
                    ['id' => $pid]
                )->find();

                if (!$product) continue; // منتج مش موجود أو مش متاح - بنتجاهله بدل ما نوقف الأوردر كله

                $total += $product['Price'] * $qty;
                $validItems[] = ['product_id' => $pid, 'quantity' => $qty, 'unit_price' => $product['Price']];
            }

            if (empty($validItems)) {
                $formError = 'مفيش أي منتج صالح في السلة، جرّب تاني.';
            } else {
                // بنلف الـ INSERT بتاع orders و order_items في transaction واحدة:
                // لو أي INSERT فشل (زي مشكلة عمود ناقص) بنرجع كل حاجة زي ما كانت
                // بدل ما يفضل عندنا order يتيم من غير order_items.
                try {
                    $db->connection->beginTransaction();

                    // ملحوظة: عمود Notes لازم يكون موجود في جدول orders، لو مش موجود
                    // ضيفه أو امسح :notes/notes من الاستعلام تحت.
                    $db->query(
                        "INSERT INTO orders (User_id, Room_id, Total_price, Status, Notes, created_at)
                         VALUES (:uid, :room_id, :total, 'processing', :notes, NOW())",
                        [
                            'uid'     => $user_id,
                            'room_id' => $room_id,
                            'total'   => $total,
                            'notes'   => $notes,
                        ]
                    );

                    // الكلاس مفهوش lastInsertId()، فبنسأل MySQL نفسه على نفس
                    // الاتصال عن آخر ID اتعمله INSERT.
                    $order_id = (int) ($db->query("SELECT LAST_INSERT_ID() AS id")->find()['id'] ?? 0);

                    if ($order_id <= 0) {
                        throw new RuntimeException('missing order id');
                    }

                    foreach ($validItems as $item) {
                        $db->query(
                            "INSERT INTO order_items (order_id, product_id, quantity, unit_price)
                             VALUES (:oid, :pid, :qty, :unit_price)",
                            [
                                'oid'        => $order_id,
                                'pid'        => $item['product_id'],
                                'qty'        => $item['quantity'],
                                'unit_price' => $item['unit_price'],
                            ]
                        );
                    }

                    $db->connection->commit();

                    // نجاح: يوديه على صفحة My Orders يشوف الأوردر اللي عمله دلوقتي
                    header('Location: ' . $base . 'my-order');
                    exit();
                } catch (Throwable $e) {
                    if ($db->connection->inTransaction()) {
                        $db->connection->rollBack();
                    }
                    $formError = 'حصل خطأ أثناء حفظ الطلب، حاول تاني.';
                    // لو حابب تشوف تفاصيل الخطأ وقت التطوير، سيب السطر ده مفعّل:
                    // $formError .= ' (' . $e->getMessage() . ')';
                }
            }
        }
    }
}

$products = $db->query("SELECT ID, Name, Price, Image FROM products WHERE Is_available = 1")->get();
$rooms    = $db->query("SELECT ID, Room_number FROM rooms")->get();
$userName = $isLoggedIn ? ($_SESSION['user']['name'] ?? 'Guest') : '';

/**
 * نفس منطق admin_avatar_url() المستخدم في admin-navbar.php - موحّد
 * عشان صورة اليوزر تتبني بنفس الطريقة (بتنضف الـ backslash من Windows
 * وبتحط الـ base url صح بدل الهاردكود اللي كان فيه '/images/').
 */
function user_avatar_url($raw, $base)
{
    if (empty($raw)) return '';
    $clean = ltrim(str_replace('\\', '/', $raw), '/');
    return $base . $clean;
}

$userAvatarSrc = $isLoggedIn ? user_avatar_url($_SESSION['user']['image'] ?? '', $base) : '';
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cafeteria</title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.1/css/all.min.css"/>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">

    <link rel="stylesheet" href="<?= $base ?>public/css/home.css">
</head>

<body>
<style>
  body {
    background: #FBF5DD;
    font-family: 'Poppins', sans-serif;
    overflow-x: hidden;
  }

  a { text-decoration: none !important; }

  /* ========== NAVBAR (نفس تصميم الأدمن بالظبط) ========== */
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

  .brand, .brand:focus, .brand:active, .brand:focus-visible {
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

  /* ===== اسم اليوزر + صورته + سهم الـ dropdown أقصى يمين النافبار ===== */
  .user-menu-btn {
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

  .user-menu-btn:hover,
  .user-menu-btn:focus {
    background: rgba(251, 245, 221, 0.22) !important;
    color: #FBF5DD !important;
  }

  .user-menu-btn::after {
    filter: invert(93%) sepia(9%) saturate(454%) hue-rotate(2deg) brightness(103%) contrast(96%) !important;
  }

  .user-topbar-img {
    width: 34px !important;
    height: 34px !important;
    object-fit: cover !important;
    border-radius: 50% !important;
    border: 2px solid #FBF5DD !important;
  }

  .user-topbar-name {
    font-weight: 700 !important;
    font-size: 14px !important;
  }

  .user-dropdown-menu {
    border-radius: 14px !important;
    border: none !important;
    overflow: hidden !important;
    margin-top: 10px !important;
  }

  .user-dropdown-menu .dropdown-item {
    padding: 10px 18px !important;
    font-weight: 600 !important;
  }

  .user-dropdown-menu .dropdown-item:active {
    background-color: #0D530E !important;
  }

  /* ========== SIDEBAR (offcanvas بنفس ستايل الأدمن) ========== */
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

  .sidebar-login-box {
    margin-top: auto !important;
    border-top: 1px solid rgba(48, 109, 41, 0.1) !important;
    padding-top: 20px !important;
  }

  /* ========== LATEST ORDER ICONS ========== */
  .latest-order-item {
    width: 60px;
    height: 60px;
    border-radius: 50%;
    background: #fff;
    border: 2px solid #0b5d1e;
    display: flex;
    align-items: center;
    justify-content: center;
    overflow: hidden;
    flex-shrink: 0;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    animation: popIn 0.3s ease;
  }

  .latest-order-item:hover {
    transform: scale(1.08);
    box-shadow: 0 3px 10px rgba(13, 83, 14, 0.3);
  }

  .latest-order-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
  }

  @keyframes popIn {
    0% { transform: scale(0.5); opacity: 0; }
    70% { transform: scale(1.1); }
    100% { transform: scale(1); opacity: 1; }
  }

  .latest-empty {
    color: #aaa;
    font-size: 14px;
    font-style: italic;
  }

  /* ========== PRODUCT CARD (نفس شكل كارت الأدمن: badge السعر في ركن الكارت) ========== */
  .product-card {
    position: relative;
    cursor: pointer;
    border-radius: 16px;
    overflow: hidden;
    transition: transform 0.2s ease, box-shadow 0.2s ease;
    border: 2px solid transparent;
    background: #fff;
  }

  .product-card:hover {
    transform: translateY(-4px);
    box-shadow: 0 8px 24px rgba(13,83,14,0.15);
    border-color: #0D530E;
  }

  .price-badge-corner {
    position: absolute;
    top: 10px;
    right: 10px;
    background: #0D530E;
    color: #FBF5DD;
    font-size: 12px;
    font-weight: 700;
    padding: 4px 12px;
    border-radius: 20px;
    line-height: 1.4;
    box-shadow: 0 2px 6px rgba(13,83,14,0.25);
  }

  /* ========== ORDER CARD ========== */
  .order-card, .menu-card {
    border-radius: 20px;
     background: #FBF5DD;
;
  }

  .confirm-btn {
    background: #0D530E;
    color: #FBF5DD;
    border-radius: 12px;
    font-size: 16px;
    border: none;
  }

  .confirm-btn:hover {
    background: #0a4010;
    color: #FBF5DD;
  }

  /* ========== الستايل المخصص للجدول ========== */
  .cart-table-container {
    max-height: 350px;
    overflow-y: auto;
    margin-bottom: 20px;
  }

  /* -/+ بقوا رصاصي زي الشكل التاني اللي منار بعتته، بدل الأحمر/الأخضر القديمين */
  .btn-minus {
    background-color: #6c757d;
    color: #ffffff;
    border: none;
    padding: 2px 10px;
    border-radius: 6px;
    font-weight: bold;
    font-size: 14px;
  }

  .btn-minus:hover {
    background-color: #5a6268;
  }

  .btn-plus {
    background-color: #ffffff;
    color: #333;
    border: 1px solid #ced4da;
    padding: 2px 10px;
    border-radius: 6px;
    font-weight: bold;
    font-size: 14px;
  }

  .btn-plus:hover {
    background-color: #f1f1f1;
  }

  .btn-delete {
    color: #d9534f;
    font-weight: bold;
    text-decoration: none;
    cursor: pointer;
    font-family: sans-serif;
  }

  .cart-qty-val {
    font-weight: bold;
    display: inline-block;
    min-width: 20px;
    text-align: center;
  }

  .cart-item-name {
    font-weight: 600;
    color: #333;
  }

  .cart-item-price {
    font-weight: 600;
    color: #555;
  }

  @media (max-width: 991px) {
    .nav-links-desktop { display: none !important; }
  }
</style>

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
      <a class="nav-link-custom active" href="<?= $base ?>home">Home</a>
      <a class="nav-link-custom" href="<?= $base ?>my-order">My Orders</a>
      <?php if ($isLoggedIn): ?>
        <a class="nav-link-custom" href="<?= $base ?>dashboard">Dashboard</a>
      <?php endif; ?>
    </div>

    <div class="d-none d-md-flex align-items-center">
      <?php if ($isLoggedIn): ?>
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
      <?php else: ?>
        <a href="<?= $base ?>login" class="login-btn">Login</a>
      <?php endif; ?>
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

      <a href="<?= $base ?>home" class="sidebar-link active">
        <i class="bi bi-house-door-fill"></i> Home
      </a>

      <a href="<?= $base ?>my-order" class="sidebar-link">
        <i class="bi bi-bag-check-fill"></i> My Orders
      </a>

      <?php if ($isLoggedIn): ?>
        <a href="<?= $base ?>dashboard" class="sidebar-link">
          <i class="bi bi-speedometer2"></i> Dashboard
        </a>

        <div class="sidebar-admin-box">
          <div class="d-flex align-items-center gap-3">
            <img src="<?= htmlspecialchars($userAvatarSrc) ?>"
                 class="admin-img"
                 alt="User"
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
      <?php else: ?>
        <div class="sidebar-login-box">
          <a href="<?= $base ?>login" class="login-btn d-block text-center w-100">
            <i class="bi bi-box-arrow-in-right me-2"></i>Login
          </a>
        </div>
      <?php endif; ?>

    </div>
  </div>
</div>

<div class="container-fluid px-4 px-md-5 my-5">
  <div class="row g-5">

    <div class="col-lg-5 border-divider pe-lg-5">
      <!-- هذا هو الجزء الخاص بـ order-card، سنقوم بتعديله -->
<div class="card order-card p-4 shadow-sm border-0">

  <?php if ($formError): ?>
    <div class="alert alert-danger py-2 px-3 small fw-bold mb-3"><?= htmlspecialchars($formError) ?></div>
  <?php endif; ?>


  <!-- نموذج الإرسال (Form) -->
  <form id="order-confirm-form" action="<?= $base ?>home" method="POST">

    <div class="table-responsive cart-table-container">
      <table class="table align-middle mb-0">
        <tbody id="cart-items">
          <!-- هنا يتم إضافة عناصر السلة ديناميكياً -->
        </tbody>
      </table>
    </div>

    <div id="cart-warning" class="text-danger fw-bold small mt-1 d-none">Please add at least one product to your order!</div>
    <hr class="my-4">

    <!-- ملاحظات الطلب -->
    <div class="mb-4">
      <label for="order-notes" class="form-label fw-bold text-secondary">Notes</label>
      <!-- تم إعطاء الـ textarea اسم 'notes' ليتم إرساله مع الفورم -->
      <textarea class="form-control bg-light" id="order-notes" name="notes" rows="3" placeholder="1 Tea Extra Sugar..."></textarea>
    </div>

    <!-- اختيار الغرفة -->
    <div class="mb-4">
      <label for="room-select" class="form-label fw-bold text-secondary">Room</label>
      <!-- تم إعطاء الـ select اسم 'room_id' ليتم إرساله مع الفورم، وإضافة خاصية required -->
      <select class="form-select bg-light" id="room-select" name="room_id" required>
        <option selected disabled value="">Choose Room...</option>
        <?php foreach ($rooms as $room): ?>
          <option value="<?= (int) $room['ID'] ?>"><?= htmlspecialchars($room['Room_number']) ?></option>
        <?php endforeach; ?>
      </select>
      <div id="room-warning" class="text-danger fw-bold small mt-1 d-none">Please select a room number!</div>
    </div>

    <!-- الإجمالي -->
    <div class="total-box d-flex justify-content-between align-items-center p-3 bg-light rounded-3 mb-4">
      <span class="total-text h4 mb-0 fw-bold">Total:</span>
      <div>
        <span class="total-price h3 mb-0 fw-bolder text-success" id="total-price">0</span>
        <span class="egp fw-bold text-success ms-1">EGP</span>
        <!-- حقل مخفي لإرسال القيمة الإجمالية (للعرض بس - السيرفر بيحسب الإجمالي الحقيقي بنفسه) -->
        <input type="hidden" id="total-input" name="total_price" value="0">
      </div>
    </div>

    <!-- حقول مخفية إضافية يتم ملؤها بالجافا سكريبت عند الضغط على الزر -->
    <!-- الشكل المتوقع لمحتوى الحقل ده: [{"id":1,"qty":2}, {"id":3,"qty":1}] -->
    <input type="hidden" id="cart-data-input" name="cart_data" value="">

    <!-- زر التأكيد (submit button) -->
    <button type="submit" class="btn confirm-btn w-100 py-3 fw-bold shadow-sm" id="confirmBtn">
      <?= $isLoggedIn ? 'Confirm Order' : 'Login to Confirm Order' ?>
    </button>

  </form>
  <!-- نهاية الفورم -->

</div>
    </div>

    <div class="col-lg-7 ps-lg-5">
      <div class="card menu-card p-4 shadow-sm border-0">
        <div class="mb-4">
          <h5 class="fw-bold text-secondary mb-3">Latest Order</h5>
          <div id="latest-order-container" class="d-flex gap-3 align-items-center flex-wrap">
            <span class="latest-empty">No items yet — tap a product to add!</span>
          </div>
        </div>

        <hr class="my-4">

        <div class="row mb-4">
          <div class="col-md-6">
            <label class="form-label fw-bold text-secondary">Search</label>
            <div class="input-group">
              <span class="input-group-text bg-light border-end-0"><i class="bi bi-search"></i></span>
              <input type="text" id="search-input" class="form-control bg-light border-start-0" placeholder="Search product...">
            </div>
          </div>
        </div>

        <div class="row row-cols-2 row-cols-sm-3 g-4" id="products-container">
            <?php
            // نفس منطق كارت المنتج بتاع الأدمن: badge السعر في ركن الكارت
            // بدل الشريط الأخضر اللي كان تحت الاسم.
            if (isset($products) && (is_array($products) || is_object($products))) {
                foreach ($products as $product) {
                    $safeName = htmlspecialchars($product['Name'], ENT_QUOTES, 'UTF-8');
                    $safeImg = htmlspecialchars($base . $product['Image'], ENT_QUOTES, 'UTF-8');
                    $fallbackImg = $base . 'public/img/default_product.svg';
                    echo "
                    <div class='col'>
                      <div class='card product-card h-100 border-0 shadow-sm text-center p-3'
                           onclick=\"addToCart({$product['ID']}, '{$safeName}', {$product['Price']}, '{$safeImg}')\">
                        <span class='price-badge-corner'>{$product['Price']} LE</span>
                        <img src='{$safeImg}' class='mx-auto mb-2 product-thumb' alt='{$safeName}' loading='lazy'
                             style='width:90px;height:90px;object-fit:cover;border-radius:50%;'
                             onerror=\"this.onerror=null;this.src='{$fallbackImg}';\">
                        <h6 class='fw-bold mb-0' style='font-size:14px;'>{$safeName}</h6>
                      </div>
                    </div>";
                }
            }
            ?>
        </div>
      </div>
    </div>

  </div>
</div>

<div id="footer-placeholder"></div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
<script src="<?= $base ?>public/js/home.js"></script>
<script src="<?= $base ?>public/js/ui-fixes.js"></script>

</body>
</html>