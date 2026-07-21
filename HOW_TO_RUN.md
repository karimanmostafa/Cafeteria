# إزاي تشغّلي المشروع (خطوة بخطوة)

## لو بتستخدمي XAMPP (الأغلب):

1. **فكي الملف المضغوط** وحطي فولدر `cafetaria-project` جوه:
   `C:\xampp\htdocs\cafetaria-project`

2. **شغّلي Apache و MySQL** من XAMPP Control Panel.

3. **اعملي الداتابيز**: افتحي `http://localhost/phpmyadmin`، اضغطي "Import"،
   واختاري ملف `schema.sql` اللي جوه المشروع. ده هيعمل الجداول كلها + بيانات تجربة.
   (لو عندك اسم قاعدة بيانات تاني عايزة تستخدميه، افتحي `schema.sql` وغيّري
   `cafeteria` لاسمك، وكمان `config.php`).

4. **راجعي `config.php`**: تأكدي إن `dbname`, `user`, `password` مطابقين لبيانات
   MySQL بتاعتك (لو XAMPP افتراضي: user=root, password= فاضية).

5. **افتحي المتصفح** على:
   `http://localhost/cafetaria-project/`

## حسابات التجربة (من schema.sql)

| الدور | Email | Password |
|---|---|---|
| Admin | admin@cafeteria.com | admin123 |
| User | user@cafeteria.com | user123 |

أو سجلي حساب جديد من `/register` (هيبقى role = user تلقائيًا).

## حاجات لازم تتأكدي منها

- **الصور**: فولدر `images/` لسه فاضي - المنتجات في `schema.sql` بتشاور على
  `images/default_product.png` وهو مش موجود فعليًا. حطي صور حقيقية أو غيّري
  المسارات من phpMyAdmin بعد الاستيراد.
- **CSS/JS**: فولدر `public/css` و `public/js` فاضيين - المشروع بيتوقع ملفات
  زي `bootstrap.css`, `home.css`, `admin-home.css`, `users.js`... لو عندك
  نسخة قديمة منهم من قبل، انسخيهم هنا.
- **mod_rewrite**: لازم يكون مفعّل في Apache عشان `.htaccess` يشتغل (XAMPP
  بيجيله مفعّل افتراضيًا عادةً، لو الروابط زي `/login` بتدي 404 جربي تتأكدي
  من `httpd.conf`: `LoadModule rewrite_module` مش معمول لها comment، والـ
  `AllowOverride All` مفعّلة للفولدر).

## ⚠️ مهم جدًا: ملفات الـ JavaScript

مبعتيليش أي ملف من `public/js/*.js` (زي `home.js`, `admin-home.js`, `users.js`...)
فمقدرتش أراجعها. حطيت ملفات `get_products.php`, `get_rooms.php`, `confirm_order.php`
وغيرهم جوه فولدر جديد اسمه **`/ajax/`** (بدل ما يكونوا متناثرين في الروت) عشان
الهيكل يبقى منظم. **لازم تتأكدي إن أي `fetch()` أو `$.ajax()` في ملفات الـ JS
بتاعتك بتنادي على المسار الصح**، يعني بدل:
```js
fetch('get_products.php')
```
لازم تبقى:
```js
fetch('/cafetaria-project/ajax/get_products.php')
```
لو حابة ابعتيلي ملفات الـ JS وأنا أظبطها بنفس الأسلوب.
