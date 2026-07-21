<?php
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    http_response_code(401);
    header('Content-Type: application/json');
    echo json_encode(['success' => false, 'message' => 'Unauthorized.']);
    exit();
}

require_once BASE_PATH . 'Database.php';
$db = new Database();

header('Content-Type: application/json');

$errors = [];

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Invalid request method.']);
    exit();
}

$name     = trim($_POST['Name'] ?? '');
$email    = trim($_POST['email'] ?? '');
$password = $_POST['password'] ?? '';
$confirm  = $_POST['confirm_password'] ?? '';
$ext      = trim($_POST['extension'] ?? '');
$room_id  = $_POST['Room_ID'] ?? '';

if ($name === '' || $email === '' || $password === '' || $room_id === '') {
    $errors[] = 'Please fill in all required fields.';
}
if ($password !== $confirm) {
    $errors[] = 'Password and confirmation do not match.';
}

$profile_picture = 'images/default_avatar.png';

if (empty($errors) && isset($_FILES['profile_picture']) && $_FILES['profile_picture']['error'] === UPLOAD_ERR_OK) {
    $tmpPath = $_FILES['profile_picture']['tmp_name'];
    $allowedMimes = ['image/jpeg', 'image/pjpeg', 'image/jpg', 'image/png', 'image/webp'];

    // finfo أحيانًا بيرجع mime غلط حسب إعدادات السيرفر، فبنستخدم getimagesize()
    // كطريقة تانية أوثق للتأكد إن الملف صورة فعلاً وتحديد نوعها.
    $imageInfo = @getimagesize($tmpPath);
    $detectedMime = $imageInfo['mime'] ?? null;

    if (!$detectedMime) {
        // getimagesize فشل، نرجع لـ finfo كخطة بديلة
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $detectedMime = finfo_file($finfo, $tmpPath);
        finfo_close($finfo);
    }

    if (!$detectedMime || !in_array($detectedMime, $allowedMimes)) {
        $errors[] = 'Image must be jpg/png/webp and smaller than 2MB.'
            . ($detectedMime ? " (detected type: {$detectedMime})" : ' (could not detect file type)');
    } elseif ($_FILES['profile_picture']['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Image must be jpg/png/webp and smaller than 2MB.';
    } else {
        $target_dir = BASE_PATH . 'images/';
        if (!is_dir($target_dir)) {
            mkdir($target_dir, 0755, true);
        }
        $safe_name   = uniqid('user_') . '_' . preg_replace('/[^A-Za-z0-9._-]/', '', basename($_FILES['profile_picture']['name']));
        $target_file = $target_dir . $safe_name;

        if (move_uploaded_file($tmpPath, $target_file)) {
            $profile_picture = 'images/' . $safe_name;
        } else {
            $errors[] = 'An error occurred while uploading the image.';
        }
    }
}

if (!empty($errors)) {
    echo json_encode(['success' => false, 'message' => implode(' ', $errors)]);
    exit();
}

try {
    $db->query("INSERT INTO users (Name, `E-mail`, Password, Profile_picture, role, Ext, Room_ID)
                VALUES (?, ?, ?, ?, 'user', ?, ?)", [
        $name,
        $email,
        password_hash($password, PASSWORD_BCRYPT),
        $profile_picture,
        $ext,
        $room_id
    ]);

    echo json_encode(['success' => true]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'Could not add user. Please try again.']);
}
