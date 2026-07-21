<?php
// ⚠️ ملف جديد لضبط الهيكل: كانت كل صفحة عندها <!DOCTYPE html> خاص بيها
// وفي نفس الوقت الـ controller كان بيحط navbar.php قبلها و footer.php
// بعدها - يعني الناتج كان فيه أكتر من <html>/<body> في نفس الصفحة
// (HTML غير صحيح وبيدخل المتصفح في quirks mode). دلوقتي في shell واحد
// مشترك: header.php يفتح <html><body>، والصفحات بقت fragments بس.
$base = $config['base_url'] ?? '/';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=no">
    <title>Cafeteria</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.1/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        /* خلفية موحّدة لكل الصفحات - بدل الأبيض الافتراضي بتاع المتصفح */
        html, body {
            background-color: #FBF5DD;
            min-height: 100%;
        }
    </style>
</head>
<body>