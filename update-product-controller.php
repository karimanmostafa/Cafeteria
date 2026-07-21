<?php
ini_set('display_errors', '0');
error_reporting(E_ALL);

if (session_status() === PHP_SESSION_NONE) { session_start(); }
header('Content-Type: application/json');

try {
    require_once __DIR__ . '/Database.php';
    $config = require __DIR__ . '/config.php';
    $db = new Database();

    if (($_SESSION['user']['role'] ?? '') !== 'admin') {
        http_response_code(403);
        echo json_encode(['success' => false, 'message' => 'Unauthorized']);
        exit();
    }

    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        http_response_code(405);
        echo json_encode(['success' => false, 'message' => 'Method not allowed']);
        exit();
    }

    $id          = $_POST['id'] ?? null;
    $name        = trim($_POST['name'] ?? '');
    $price       = $_POST['price'] ?? '';
    $category_id = $_POST['category_id'] ?? '';

    if (!$id || !is_numeric($id) || $name === '' || !is_numeric($price) || $price <= 0 || $category_id === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields with valid values.']);
        exit();
    }

    $product = $db->query("SELECT * FROM products WHERE ID = :id", ['id' => $id])->find();
    if (!$product) {
        http_response_code(404);
        echo json_encode(['success' => false, 'message' => 'Product not found.']);
        exit();
    }

    $imagePath = $product['Image'];

    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $mime = null;
        if (function_exists('finfo_open')) {
            $finfo = finfo_open(FILEINFO_MIME_TYPE);
            if ($finfo) {
                $mime = finfo_file($finfo, $_FILES['image']['tmp_name']);
                finfo_close($finfo);
            }
        }
        $ext = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
        $allowedMimes = ['image/jpeg', 'image/png', 'image/webp'];
        $allowedExts  = ['jpg', 'jpeg', 'png', 'webp'];
        $mimeOk = $mime ? in_array($mime, $allowedMimes) : in_array($ext, $allowedExts);

        if ($mimeOk && $_FILES['image']['size'] <= 3 * 1024 * 1024) {
            $target_dir = BASE_PATH . 'images/';
            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0755, true);
            }
            $safe_name   = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', basename($_FILES['image']['name']));
            $target_file = $target_dir . $safe_name;

            if (@move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
                $imagePath = 'images/' . $safe_name;
            }
        }
    }

    $db->query(
        "UPDATE products SET Name = :name, Price = :price, Category_id = :cat_id, Image = :image WHERE ID = :id",
        [
            'name'   => $name,
            'price'  => $price,
            'cat_id' => $category_id,
            'image'  => $imagePath,
            'id'     => $id
        ]
    );

    $updated = $db->query(
        "SELECT p.*, c.Name AS category_name FROM products p LEFT JOIN categories c ON p.Category_id = c.ID WHERE p.ID = :id",
        ['id' => $id]
    )->find();

    echo json_encode(['success' => true, 'product' => $updated]);

} catch (Throwable $e) {
    error_log('update-product-action error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}