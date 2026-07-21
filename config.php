<?php
// شغّالة على قاعدة البيانات "cafeteria_db" (من ملف الدامب اللي جاي من phpMyAdmin).
// لو أي ملف تاني في المشروع بيتصل بقاعدة البيانات مباشرة عبر mysqli بدل ما
// يمر من هنا، لازم يتحدّث برضه يستخدم نفس الاسم "cafeteria_db".

// ده كان السبب في وقوع صفحة my-order.php (والداش بورد بشكل عام):
// كان فيه include بيستخدم BASE_PATH كـ constant، لكن الملف ده كان بيرجّعها
// كـ مفتاح jowa array بس ('base_path') من غير ما يعرّفها كـ constant حقيقي.
// بالتالي أي include بـ BASE_PATH كان بيرمي Fatal Error ويوقف الصفحة كلها.
if (!defined('BASE_PATH')) {
    define('BASE_PATH', __DIR__ . DIRECTORY_SEPARATOR);
}

return [
    'host'      => '127.0.0.1',
    'dbname'    => 'cafeteria_db',
    'port'      => 3306,
    'user'      => 'root',
    'password'  => '',
    'charset'   => 'utf8mb4',
    'base_url'  => '/',
    'base_path' => BASE_PATH,
];