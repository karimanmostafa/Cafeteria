<?php
// اتشال المسار الثابت "D:/my web project/cafetaria-project/" - ده كان
// هيبوظ على أي جهاز غير جهازك بالظبط. اتستخدم BASE_PATH بدل منه.
if (!isset($_SESSION['user']['id']) || ($_SESSION['user']['role'] ?? '') !== 'admin') {
    header('Location: ' . $config['base_url'] . 'login');
    exit();
}

require_once BASE_PATH . 'Database.php';
$db = new Database();

// كان بيجيب rooms.room_number (بحروف صغيرة) لكن اسم العمود الحقيقي
// في الجدول Room_number - عملت alias صريح يطابق اللي متوقعه users-view.php.
$users = $db->query("
    SELECT users.*, rooms.Room_number AS room_number
    FROM users
    LEFT JOIN rooms ON users.Room_ID = rooms.ID
    WHERE users.role = 'user'
")->get();

// كانت ناقصة أصلاً - عشان كده الـ "Select Room" في مودال Add User كان بيفضل فاضي.
// users-view.php محتاج $rooms عشان يعمل loop عليها في الـ <select name="Room_ID">.
$rooms = $db->query("
    SELECT * FROM rooms
    ORDER BY Room_number ASC
")->get();

include BASE_PATH . 'partions/admin-navbar.php';
require BASE_PATH . 'views/users-view.php';
include BASE_PATH . 'partions/footer.php';