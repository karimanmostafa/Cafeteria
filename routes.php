<?php

return [
    // المسارات الأساسية
    '/'                     => 'home.php',
    '/login'                => 'login_view.php',
    '/login-action'         => 'login_controller.php',
    '/register'             => 'register_view.php',
    '/register-action'      => 'register-controller.php',
    '/logout'               => 'logout.php',

    // صفحات اليوزر العادي
    '/home'                 => 'home.php',
    '/user'                 => 'user.php',
    '/my-order'             => 'my-order.php',

    // نسيان / استرجاع الباسورد
    '/forget-password'      => 'forget-password.php',
    '/verify-code'          => 'verify-code.php',
    '/reset-password'       => 'reset-password_view.php',

    // مسارات المنتجات
    '/products'             => 'all_products_view.php',
    '/add-product'          => 'add_product_view.php',
    '/add-product-action'   => 'add-product-controller.php',
    '/edit-product'         => 'edit_product.php',
    '/update-product-action'=> 'update-product-controller.php',
    '/delete-product'       => 'delete-product.php',

    // مسارات الإدارة (الأدمن)
    '/admin-home'           => 'app/controllers/admin-home.php',
    '/admin-users'          => 'app/controllers/users.php',
    '/admin/checks'         => 'app/controllers/admin-checks.php',
    '/admin/manual_order'   => 'app/controllers/admin-manualOrder.php',
    '/admin-profile'        => 'app/controllers/admin-profile.php',
      '/admin-edit-profile'   => 'app/controllers/admin-edit-profile.php',  
    '/dashboard'             => 'dashboard.php',

    // العمليات (Actions)
    '/save-order'           => 'app/controllers/save-order.php',
    '/delete-user'          => 'app/controllers/delete-user.php',
    '/update-user'          => 'app/controllers/update-user.php',
    '/add-user'             => 'app/controllers/add-user.php',
    '/get_products.php' => 'get_products.php',
    '/get_rooms.php'    => 'get_rooms.php',
   '/footer.php'        => 'footer.php',
];