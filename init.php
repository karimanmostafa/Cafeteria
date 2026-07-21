<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// كان هذا الملف بيعرّف config مستقل بقاعدة بيانات اسمها "cafeteria"
// بينما config.php الرئيسي كان بيستخدم "cafeteria_db" - ده كان بيسبب
// إن الـ AJAX endpoints (get_products, get_rooms...) تتصل بقاعدة
// بيانات مختلفة عن باقي الموقع. دلوقتي كله بيستخدم نفس config.php.
require_once __DIR__ . '/Database.php';
$config = require __DIR__ . '/config.php';
$db = new Database();
