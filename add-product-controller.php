<?php
// اتلف الكود كله جوه try/catch + قفلت عرض الـ PHP warnings كـ HTML، عشان
// أي خطأ بسيط (زي extension ناقصة أو مشكلة رفع صورة) يترجع كـ JSON نضيف
// بدل ما يطبع HTML/warning قبل الـ JSON ويكسر res.json() في المتصفح
// (وده كان سبب رسالة "Network error" اللي بتظهرلك حتى لو مفيش مشكلة شبكة).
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

    $name        = trim($_POST['name'] ?? '');
    $price       = $_POST['price'] ?? '';
    $category_id = $_POST['category_id'] ?? '';

    if ($name === '' || !is_numeric($price) || $price <= 0 || $category_id === '') {
        http_response_code(422);
        echo json_encode(['success' => false, 'message' => 'Please fill in all fields with valid values.']);
        exit();
    }

    $imagePath = 'images/default_product.png';

    if (!empty($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        // finfo مش متاحة على كل سيرفر - لو مش موجودة منعتمدش عليها ونتحقق
        // بامتداد الملف بس بدل ما نعمل Fatal error يكسر الـ JSON.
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

        if (!$mimeOk || $_FILES['image']['size'] > 3 * 1024 * 1024) {
            http_response_code(422);
            echo json_encode(['success' => false, 'message' => 'Image must be jpg/png/webp and under 3MB.']);
            exit();
        }

        $target_dir = BASE_PATH . 'images/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $safe_name   = time() . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', basename($_FILES['image']['name']));
        $target_file = $target_dir . $safe_name;

        if (@move_uploaded_file($_FILES['image']['tmp_name'], $target_file)) {
            $imagePath = 'images/' . $safe_name;
        } else {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Could not save the uploaded image. Check that the images/ folder is writable.']);
            exit();
        }
    }

    $db->query("INSERT INTO products (Name, Price, Image, Category_id, Is_available) VALUES (:name, :price, :image, :cat_id, 1)", [
        'name'   => $name,
        'price'  => $price,
        'image'  => $imagePath,
        'cat_id' => $category_id
    ]);

    $newId = $db->connection->lastInsertId();
    $product = $db->query(
        "SELECT p.*, c.Name AS category_name FROM products p LEFT JOIN categories c ON p.Category_id = c.ID WHERE p.ID = :id",
        ['id' => $newId]
    )->find();

    echo json_encode(['success' => true, 'product' => $product]);

} catch (Throwable $e) {
    error_log('add-product-action error: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Server error: ' . $e->getMessage()]);
}