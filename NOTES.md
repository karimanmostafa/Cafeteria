# ملخص التعديلات - Cafeteria Project

## 🔴 أهم حاجة اتصلحت (السبب الرئيسي إن الموقع كان بايظ بالكامل)
`index.php` كان بيحمّل `router.php` **جوه** شرط `if (isset($_SESSION['user_id']))`،
ومحدش في المشروع كله كان بيحط `$_SESSION['user_id']` أصلاً (كان فيه
`$_SESSION['user']['id']` كـ array في `login_controller.php`). النتيجة:
الراوتر مكانش بيشتغل خالص. اتصلح، والراوتر بقى يتحمل دايمًا.

## 🔐 الأمان
- `admin-profile.php` كان فيه سطرين بيفرضوا كل زائر يبقى admin رقم 1 (debug code منسي) - اتشالوا.
- `delete-user.php`, `update-user.php`, `add-user.php`, `admin-home.php`, `users.php`,
  `admin-checks.php`, `admin-manualOrder.php` - محدش منهم كان بيتحقق إن الشخص admin.
  اتضاف `authorize`/guard على كل واحد فيهم.
- `forget-password.php`, `verify-code.php`, `reset-password_view.php`, `my-order.php` -
  كانوا بيستخدموا mysqli + string concatenation (SQL Injection مباشرة). اتحولوا كلهم
  لـ prepared statements عبر كلاس `Database`.
- `reset-password_view.php` كان بيخزن الباسورد الجديد **plaintext** - اتضاف `password_hash()`.
- `login_controller.php` كان بيقرا `$user['Role']` (بحرف كبير) بدل `role` - كان دايمًا بيرجع null.

## 🗄️ توحيد قاعدة البيانات
كان فيه 3 أسماء مختلفة لقاعدة البيانات في نفس المشروع (`cafeteria_db` في config.php،
`cafeteria` في init.php، و`cafeteria` تاني في اتصالات mysqli المباشرة). اتوحدوا كلهم
على `cafeteria` في `config.php` - **راجعيها وغيّريها لو اسم قاعدة بياناتك الحقيقي مختلف**.

## 🧩 مشاكل ملفات/مسارات مش متطابقة
كانت فيه ملفات كتير بتعمل `require` لملفات بأسماء مختلفة عن الملفات الحقيقية:
- `add-user.php` كان بيطلب `views/add_user.view.php` والملف الحقيقي `add_user_view.php`
- `admin-manualOrder.php` كان بيطلب `admin-manualOrder.view.php` والحقيقي `admin-manualOrder_view.php`
- `admin-checks.php` نفس المشكلة مع `admin-checks_view.php`
- `admin-profile.php` نفس المشكلة مع `admin_page_view.php`

كل دي اتصلحت، والمشروع دلوقتي بنية موحّدة:
```
/index.php, router.php, routes.php, config.php, Database.php...
/app/controllers/   → المتحكمات (admin, users, orders...)
/views/             → الـ views اللي ليها controller منفصل
/views/errors/       → صفحات 403/404/200
/partions/          → header.php, admin-navbar.php, footer.php (fragments)
/ajax/              → get_products.php, get_rooms.php, confirm_order.php... (endpoints بتتنادى بـ fetch)
```

## 🧱 الهيكل العام (Layout)
كانت كل صفحة عندها `<!DOCTYPE html>` و`<head>`/`<body>` خاص بيها، وفي نفس الوقت
الـ controller كان بيحط `admin-navbar.php` قبلها و`footer.php` بعدها - يعني الصفحة
طالعة فيها أكتر من `<html>` واحد (HTML مش صحيح). اتعمل `partions/header.php` مشترك
بيفتح الصفحة مرة واحدة بس، والـ views بقت fragments تتحط جواه.

## 🐛 باقي الأخطاء المهمة اللي اتصلحت
- `admin-manualOrder.php`: كان بيعرض الـ view **قبل** ما يحسب الطلبات المعلقة ويعالج
  زرار "Deliver" - يعني الصفحة كانت فاضية دايمًا وزرار التسليم مكانش بيشتغل. اتصلح الترتيب.
- `add_user_view.php`: الفورم كان بيبعت البيانات لـ `/cafetaria-project/login-submit`
  (مسار تسجيل دخول!) بدل `/add-user`.
- `add_product_view.php` / `edit_product_view.php`: الفورم كان بيعمل submit حقيقي
  للسيرفر، لكن الـ JS كان بيعمل `preventDefault()` ويحفظ في `localStorage` بس! يعني
  إضافة/تعديل منتج مكانش بيتسجل في الداتابيز خالص. اتشال الكود ده والفورم بقى بيبعت فعليًا.
  كمان `update-product-controller.php` و`delete-product.php` مكانوش موجودين خالص - اتعملوا.
- `my-order.php`: كان بيستخدم أسماء أعمدة مش موجودة في السكيما الحقيقية (`order_date`,
  `room_no`, `status` بحروف صغيرة، `o.id`...) - يعني كان هيدي error أو نتائج فاضية
  في أي حالة. اتصلح ليطابق السكيما الحقيقية. كمان كان بيدي `user_id = 1` كـ default
  لأي زائر مش مسجل دخول (يشوف/يلغي طلبات حد تاني) - اتشالت واتحطت مكانها تسجيل دخول إجباري.
- `get_latest_order.php`: كان فاتح اتصال mysqli منفصل بقاعدة بيانات باسم مختلف
  (`cafeteria_db`) - اتحول لاستخدام نفس `Database` class.
- `login-submit.php` و `login.php`: مسارين قديمين مش متوصلين بـ routes.php خالص
  ومش متوافقين مع شكل السيشن الحالي - **اتشالوا من المشروع الجديد**، `login_controller.php`
  هو المسار الرسمي الوحيد دلوقتي (`/login-action`).
- `dashboard.php` / `dashboard_view.php`: نسخة قديمة مهجورة فيها بيانات وهمية (اسم
  "Jone" وأرقام ثابتة) بديلة عن admin-profile - خليتها بس تعمل redirect لـ admin-profile.
- `home.php`, `user.php`: كانوا صفحات ثابتة (hardcoded "Ahmed Mohamed") من غير أي
  اتصال بالداتابيز أو تسجيل دخول - اتصلحوا يجيبوا بيانات اليوزر الحقيقي من السيشن/الداتابيز.

## ⚠️ حاجات لسه محتاجة منك
1. **4 ملفات partial مكنتش موجودة خالص** عندي وعملتلها نسخة بسيطة شغالة:
   `partions/admin-navbar.php`, `partions/footer.php`, `partions/header.php` (جديد)،
   و`partions/user-navbar.php` / `partions/user-sidebar.php` **لسه ناقصين** -
   استخدمتهم بس في `my-order.php`/`forget-password.php`/`verify-code.php`/
   `reset-password_view.php` - لازم تبعتيهملي أو تعمليهم عشان الصفحات دي تشتغل كامل.
2. **راجعي `config.php`**: اسم قاعدة البيانات، والـ user/password بتوع MySQL.
3. **ملفات CSS/JS** زي `public/css/bootstrap.css`, `public/js/bootstrap.js`,
   `public/js/users.js`, `public/js/add_user.js`... افترضت وجودها زي ما كانت متوقعة
   في الكود الأصلي - لو مش موجودة فعليًا هتحتاجي تضيفيها.
4. **ملفات مش مستخدمة دلوقتي** (legacy/duplicate) وسبتها من غير تعديل:
   `all_product.php`, `edit_product_view.php`, `products.json`, `dashboard_view.php`,
   `login-submit.php`, `login.php` - ممكن تتمسح لو مش محتاجاها.
5. تم عمل `php -l` (syntax check) على كل الملفات الـ 51 ولا يوجد أخطاء syntax.

## 🆕 ملفات جديدة اتعملت من الصفر (مكانتش موجودة خالص)
- `logout.php` (كان مفيش أي طريقة تعملي بيها logout)
- `update-product-controller.php` (فورم Edit Product مكانش ليه backend خالص)
- `delete-product.php` (زرار Delete في صفحة المنتجات مكانش شغال)
- `partions/header.php` (لضبط بنية الصفحة الموحدة)
