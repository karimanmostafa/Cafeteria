<?php
if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

if (($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(403);
    echo json_encode(['success' => false, 'message' => 'Unauthorized']);
    exit;
}

require_once __DIR__ . '/Database.php';
$db = new Database();

$data = json_decode(file_get_contents('php://input'), true);

if (!empty($data['id']) && is_numeric($data['id'])) {
    $db->query("DELETE FROM products WHERE ID = :id", ['id' => $data['id']]);
    echo json_encode(['success' => true]);
} else {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid ID']);
}
