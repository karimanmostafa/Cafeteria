<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once BASE_PATH . 'Database.php';
require_once BASE_PATH . 'functions.php';

// نفس فحص الصلاحية المستخدم في admin-profile.php - لازم يكون
// عامل تسجيل دخول admin حقيقي قبل ما يوصل للصفحة دي.
authorize(isset($_SESSION['user']['id']) && ($_SESSION['user']['role'] ?? '') === 'admin');

$config = require BASE_PATH . 'config.php';
$db     = new Database();
$admin_id = $_SESSION['user']['id'];

$errors  = [];
$success = false;

// ---------- معالجة الفورم عند الإرسال ----------
if ($_SERVER['REQUEST_METHOD'] === 'POST') {

    // ---- كشف حالة تجاوز post_max_size: الفورم كله (مش الصورة بس)
    // بيضيع وقتها من غير أي error، فبنطلع رسالة واضحة بدل السكوت.
    if (empty($_POST) && empty($_FILES) && (int) ($_SERVER['CONTENT_LENGTH'] ?? 0) > 0) {
        $errors[] = 'البيانات المرسلة (بما فيها الصورة) أكبر من الحد المسموح به في السيرفر (post_max_size في php.ini). قلّلي حجم الصورة أو ارفعي القيمة دي وجربي تاني.';
    }

    $name  = trim($_POST['name'] ?? '');
    $email = trim($_POST['email'] ?? '');
    $ext   = trim($_POST['ext'] ?? '');

    $current_password = $_POST['current_password'] ?? '';
    $new_password      = $_POST['new_password'] ?? '';
    $confirm_password  = $_POST['confirm_password'] ?? '';

    // ---- فاليديشن أساسي ----
    if ($name === '') {
        $errors[] = 'الاسم مطلوب.';
    }
    if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = 'برجاء إدخال بريد إلكتروني صحيح.';
    } else {
        // تأكد إن الإيميل مش مستخدم من يوزر تاني
        $emailOwner = $db->query(
            "SELECT ID FROM users WHERE `E-mail` = :email AND ID != :id",
            [':email' => $email, ':id' => $admin_id]
        )->find();
        if ($emailOwner) {
            $errors[] = 'البريد الإلكتروني ده مستخدم بالفعل.';
        }
    }

    // ---- تغيير الباسورد (اختياري) ----
    $newHashedPassword = null;
    if ($current_password !== '' || $new_password !== '' || $confirm_password !== '') {
        $currentUser = $db->query("SELECT Password FROM users WHERE ID = :id", [':id' => $admin_id])->find();

        if (!$currentUser || !password_verify($current_password, $currentUser['Password'])) {
            $errors[] = 'كلمة المرور الحالية غير صحيحة.';
        } elseif (strlen($new_password) < 6) {
            $errors[] = 'كلمة المرور الجديدة لازم تكون 6 حروف على الأقل.';
        } elseif ($new_password !== $confirm_password) {
            $errors[] = 'تأكيد كلمة المرور مش مطابق.';
        } else {
            $newHashedPassword = password_hash($new_password, PASSWORD_DEFAULT);
        }
    }

    // ---- كشف صريح لحالة file_uploads = Off في php.ini ----
    // في الحالة دي PHP بيقبل باقي حقول الفورم عادي (الاسم/الإيميل)
    // بس بيتجاهل جزء الملف تمامًا من غير أي error، فكان الكود القديم
    // بيفسّرها بالغلط كأن "محدش اختار صورة" ويكمل عادي بنجاح مزيف.
    $fileUploadsEnabled = (bool) ini_get('file_uploads');
    if (!$fileUploadsEnabled && !empty($_SERVER['CONTENT_TYPE']) && stripos($_SERVER['CONTENT_TYPE'], 'multipart/form-data') !== false) {
        $errors[] = 'رفع الملفات متوقف حاليًا على السيرفر (file_uploads = Off في php.ini). فعّليها وأعيدي تشغيل Apache عشان تقدري ترفعي صورة.';
    }

    // ---- رفع صورة جديدة (اختياري) ----
    $newImagePath = null;
    if ($fileUploadsEnabled && !empty($_FILES['profile_picture']['name'])) {
        $file = $_FILES['profile_picture'];

        $allowedExt = ['jpg', 'jpeg', 'png', 'webp'];
        $ext_lower  = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));

        if ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'حصل خطأ أثناء رفع الصورة.';
        } elseif (!in_array($ext_lower, $allowedExt, true)) {
            $errors[] = 'صيغة الصورة لازم تكون jpg, jpeg, png أو webp.';
        } elseif ($file['size'] > 3 * 1024 * 1024) {
            $errors[] = 'حجم الصورة أكبر من 3 ميجا.';
        } else {
           $uploadDir = BASE_PATH . 'images/';
            if (!is_dir($uploadDir)) {
                mkdir($uploadDir, 0755, true);
            }

            $newFileName = 'admin_' . $admin_id . '_' . time() . '.' . $ext_lower;
            $destination = $uploadDir . $newFileName;

            if (move_uploaded_file($file['tmp_name'], $destination)) {
                $newImagePath = 'images/' . $newFileName;
            } else {
                $errors[] = 'مقدرناش نحفظ الصورة على السيرفر.';
            }
        }
    }

    // ---- لو مفيش أخطاء، نحدّث الداتابيز ----
    if (empty($errors)) {

        $sql = "UPDATE users SET Name = :name, `E-mail` = :email, Ext = :ext";
        $params = [
            ':name'  => $name,
            ':email' => $email,
            ':ext'   => $ext,
        ];

        if ($newImagePath !== null) {
            $sql .= ", Profile_picture = :image";
            $params[':image'] = $newImagePath;
        }
        if ($newHashedPassword !== null) {
            $sql .= ", Password = :password";
            $params[':password'] = $newHashedPassword;
        }

        $sql .= " WHERE ID = :id";
        $params[':id'] = $admin_id;

        $db->query($sql, $params);

        // تحديث السيشن فورًا عشان النافبار والاسم يتغيروا من غير لوج اوت
        $_SESSION['user']['name']  = $name;
        $_SESSION['user']['email'] = $email;
        $_SESSION['user']['ext']   = $ext;
        if ($newImagePath !== null) {
            $_SESSION['user']['image'] = $newImagePath;
        }

        $success = true;
    }
}

// ---------- بيانات الأدمن الحالية لعرضها في الفورم ----------
$admin_profile_data = $db->query(
    "SELECT Name, `E-mail`, Profile_picture, role, Ext FROM users WHERE ID = :id",
    [':id' => $admin_id]
)->find();

$current_admin_name  = $_SESSION['user']['name']  ?? ($admin_profile_data['Name'] ?? '');
$current_admin_image = $_SESSION['user']['image'] ?? ($admin_profile_data['Profile_picture'] ?? '');

require BASE_PATH . 'partions/header.php';
require BASE_PATH . 'partions/admin-navbar.php';
require BASE_PATH . 'views/admin_edit_profile_view.php';
require BASE_PATH . 'partions/footer.php';