<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once BASE_PATH . 'Database.php';
require_once BASE_PATH . 'functions.php';

// كان هنا كود بيفرض إن أي حد بيفتح الصفحة يبقى Admin رقم 1 تلقائيًا:
//   $_SESSION["user_id"] = 1; $_SESSION["user_role"] = "admin";
// ده كان debug code اتنسى وسايبه ثغرة أمنية كبيرة - أي زائر
// كان بيقدر يشوف بروفايل الأدمن. اتشال خالص واتحط مكانه تحقق حقيقي.
authorize(isset($_SESSION['user']['id']) && ($_SESSION['user']['role'] ?? '') === 'admin');

$db = new Database();
$admin_id = $_SESSION['user']['id'];

$admin_profile_data = $db->query(
    "SELECT Name, `E-mail`, Profile_picture, role, Ext FROM users WHERE ID = :id",
    [":id" => $admin_id]
)->find();

// ---------- إحصائيات عامة ----------
$products_count = $db->query("SELECT COUNT(ID) AS count FROM products")->find()['count'] ?? 0;
$users_count    = $db->query("SELECT COUNT(ID) AS count FROM users WHERE role = 'user'")->find()['count'] ?? 0;

$today               = date("Y-m-d");
$orders_today_count = $db->query(
    "SELECT COUNT(ID) AS count FROM orders WHERE DATE(created_at) = :today",
    [":today" => $today]
)->find()['count'] ?? 0;

$total_orders_count = $db->query("SELECT COUNT(ID) AS count FROM orders")->find()['count'] ?? 0;

$total_revenue = $db->query(
    "SELECT COALESCE(SUM(Total_price), 0) AS total FROM orders WHERE Status = 'done'"
)->find()['total'] ?? 0;

// ---------- تفصيل الطلبات حسب الحالة ----------
$status_rows = $db->query("SELECT Status, COUNT(ID) AS count FROM orders GROUP BY Status")->get();
$status_counts = [
    'processing'       => 0,
    'out_for_delivery' => 0,
    'done'             => 0,
    'cancelled'        => 0,
];
foreach ($status_rows as $row) {
    if (isset($status_counts[$row['Status']])) {
        $status_counts[$row['Status']] = (int) $row['count'];
    }
}

// ---------- آخر الطلبات ----------
$recent_orders = $db->query(
    "SELECT o.ID, o.created_at, o.Status, o.Total_price, o.Notes,
            u.Name AS user_name, r.Room_number,
            (SELECT COUNT(*) FROM order_items oi WHERE oi.order_id = o.ID) AS items_count
     FROM orders o
     JOIN users u ON o.User_id = u.ID
     LEFT JOIN rooms r ON o.Room_id = r.ID
     ORDER BY o.created_at DESC
     LIMIT 8"
)->get();

require BASE_PATH . 'partions/header.php';
// الناف بار كان ناقص من الصفحة دي أصلاً - عشان كده كانت بتظهر من غيره.
require BASE_PATH . 'partions/admin-navbar.php';
require BASE_PATH . 'views/admin_page_view.php';
require BASE_PATH . 'partions/footer.php';