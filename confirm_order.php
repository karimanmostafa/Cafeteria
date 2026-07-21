<?php
require_once './init.php';
header('Content-Type: application/json');

// ملحوظة: الملف ده بيعمل نفس وظيفة app/controllers/save-order.php تقريبًا.
// سيبته شغال للتوافق مع أي كود جافاسكريبت قديم بينده عليه، لكن يفضل
// الاعتماد على save-order.php بس عشان متبقاش عندك مسارين لنفس العملية.
$data = json_decode(file_get_contents('php://input'), true);

if (empty($data['room_id']) || empty($data['cart'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Missing data']);
    exit;
}

// كانت هنا بتقرا $_SESSION['user']['ID'] بحرف كبير، لكن شكل السيشن
// الموحّد في المشروع بيحفظ 'id' بحروف صغيرة.
$user_id = $_SESSION['user']['id'] ?? null;
if (!$user_id) {
    http_response_code(401);
    echo json_encode(['error' => 'Not logged in']);
    exit;
}

$room_id = $data['room_id'];
$notes   = trim($data['notes'] ?? '');
$cart    = $data['cart'];
$total   = array_sum(array_map(fn($i) => $i['price'] * $i['quantity'], $cart));

try {
    $db->query("INSERT INTO orders (User_id, Room_id, Notes, Total_price, Status, created_at) VALUES (?, ?, ?, ?, 'processing', NOW())",
        [$user_id, $room_id, $notes, $total]);

    $order_id = $db->connection->lastInsertId();

    foreach ($cart as $item) {
        $db->query("INSERT INTO order_items (order_id, product_id, quantity, unit_price) VALUES (?, ?, ?, ?)",
            [$order_id, $item['id'], $item['quantity'], $item['price']]);
    }

    echo json_encode(['success' => true, 'order_id' => $order_id]);
} catch (Exception $e) {
    error_log($e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => 'Could not save order']);
}
