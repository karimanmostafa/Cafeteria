<?php
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}


require_once BASE_PATH . 'Database.php';
$config = require BASE_PATH . 'config.php';
$db = new Database();

// كانت هذه المعالجة (تسليم الطلب) بعد ما الصفحة اتطبعت بالكامل!
// header() مكانش بيشتغل لأن الهيدرز كانت اتبعتت خلاص، وكمان
// $pendingOrders كان بيتحسب بعد الـ view، يعني الصفحة كانت
// بتظهر فاضية دايمًا. اتنقل الكود كله فوق قبل أي include.
if ($_SERVER['REQUEST_METHOD'] === 'POST' && in_array($_POST['action'] ?? '', ['deliver', 'cancel'], true)) {

    $orderId = filter_input(INPUT_POST, 'order_id', FILTER_VALIDATE_INT);
    $action  = $_POST['action'];
    $newStatus = $action === 'deliver' ? 'done' : 'cancelled';

    if ($orderId) {
        $exists = $db->query(
            "SELECT ID FROM orders WHERE ID = :id AND Status = 'processing'",
            [':id' => $orderId]
        )->get();

        if ($exists) {
            $db->query(
                "UPDATE orders SET Status = :status WHERE ID = :id AND Status = 'processing'",
                [':status' => $newStatus, ':id' => $orderId]
            );
        }
    }

    header('Location: ' . $config['base_url'] . 'admin/manual_order');
    exit;
}

$rooms    = $db->query("SELECT Room_number FROM rooms")->get();
$users    = $db->query("SELECT Name, role FROM users")->get();
$products = $db->query("SELECT * FROM products")->get();

// ضفنا o.Notes هنا عشان تبان ملاحظات الأوردر في صفحة الـ Manual Order.
// لازم نضيفها في الـ GROUP BY كمان لأنها مش جوه دالة تجميع (SUM/COUNT).
$pendingOrders = $db->query("
    SELECT 
        o.ID, 
        o.created_at, 
        u.Name, 
        r.Room_number, 
        u.Ext,
        o.Notes,
        COALESCE(SUM(oi.quantity * p.Price), 0) AS TotalAmount
    FROM orders o
    JOIN users u        ON o.User_id      = u.ID
    JOIN rooms r         ON o.Room_id      = r.ID
    JOIN order_items oi ON o.ID           = oi.order_id
    JOIN products p     ON oi.product_id  = p.ID
    WHERE o.Status = 'processing'
    GROUP BY o.ID, o.created_at, u.Name, r.Room_number, u.Ext, o.Notes
    ORDER BY o.created_at ASC
")->get();

foreach ($pendingOrders as &$order) {
    $itemsQuery = "SELECT oi.quantity, p.Name, p.Image, p.Price
                   FROM order_items oi
                   JOIN products p ON oi.product_id = p.ID
                   WHERE oi.order_id = :oid";
    $order['items'] = $db->query($itemsQuery, [':oid' => $order['ID']])->get();
}
unset($order);

include BASE_PATH . 'partions/header.php';
include BASE_PATH . 'partions/admin-navbar.php';
require BASE_PATH . 'views/admin-manualOrder_view.php';
include BASE_PATH . 'partions/footer.php';