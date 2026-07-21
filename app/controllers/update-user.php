<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

header('Content-Type: application/json');

if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/../../Database.php';
$db = new Database();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);

    if (!isset($data['id'], $data['name'], $data['room'], $data['ext'])) {
        echo json_encode(['success' => false, 'message' => 'Missing fields']);
        exit;
    }

    // الـ room في الـ JS بيبعت room_number مش Room_ID
    // لازم نجيب الـ Room_ID من جدول rooms
    $roomRow = $db->query("SELECT ID FROM rooms WHERE Room_number = :room", ['room' => $data['room']])->find();

    if (!$roomRow) {
        echo json_encode(['success' => false, 'message' => 'Room not found']);
        exit;
    }

    $db->query(
        "UPDATE users SET Name = :name, Room_ID = :room_id, Ext = :ext WHERE ID = :id",
        [
            'name'    => $data['name'],
            'room_id' => $roomRow['ID'],
            'ext'     => $data['ext'],
            'id'      => $data['id']
        ]
    );

    echo json_encode(['success' => true]);
}
