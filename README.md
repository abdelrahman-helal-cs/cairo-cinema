# نظام حجز تذاكر السينما — Cinema Ticket Booking System

موقع كامل وشغّال مبني على وثيقة مشروع Software Engineering (المتطلبات، الـ Use Cases، الـ Class Diagram، والـ ERD).
المشروع مقسّم بنفس الطبقات اللي في الوثيقة: **Interfaces → Controllers → Services → Data**،
والداتابيز فيها نفس الجداول اللي في الـ ERD.

**التقنية:** PHP (من غير أي مكتبات خارجية أو Composer) + MySQL/MariaDB — يعني بيشتغل على XAMPP اللي عندك على طول.

---

## 1) طريقة التشغيل (5 دقايق)

1. فك ضغط المشروع بحيث يبقى فيه فولدر اسمه `cinema` جوّه `htdocs`:
   `C:\xampp\htdocs\cinema`
   (يعني المسار `C:\xampp\htdocs\cinema\index.php` لازم يكون موجود).

2. افتح **XAMPP Control Panel** وشغّل **Apache** و **MySQL**.

3. استورد الداتابيز، فيه طريقتين:

   **من phpMyAdmin:**
   - افتح `http://localhost/phpmyadmin`
   - تبويب **Import** → اختار ملف `database/schema.sql` → **Go**
     (الملف ده بيعمل الداتابيز `cinema` والجداول كلها)
   - تاني: **Import** → اختار `database/seed.sql` → **Go**
     (ده بيحط بيانات تجريبية: أفلام، فروع، قاعات، مواعيد، وحسابات)

   **أو من الـ Command Prompt:**
   ```
   cd C:\xampp\htdocs\cinema
   C:\xampp\mysql\bin\mysql.exe -u root < database\schema.sql
   C:\xampp\mysql\bin\mysql.exe -u root < database\seed.sql
   ```

4. افتح المتصفح على: **http://localhost/cinema**

5. لو كلمة سر MySQL عندك مش فاضية، عدّلها في `config/config.php` (قسم `db`).

> **ملاحظة مهمة:** لو ظهرت صفحة 404 في أي لينك، ده معناه إن `mod_rewrite` مش شغّال.
> افتح `C:\xampp\apache\conf\httpd.conf` وتأكد إن السطر ده مش متعلّم عليه `#`:
> `LoadModule rewrite_module modules/mod_rewrite.so`
> وتأكد إن `AllowOverride All` موجودة في إعدادات فولدر `htdocs`، وبعدها اعمل Restart للـ Apache.
> (ولو لسه فيه مشكلة، اللينكات بتشتغل كمان بالشكل `http://localhost/cinema/index.php/movies`.)

---

## 2) حسابات الدخول التجريبية

| الدور | الإيميل | الباسورد | بيشوف إيه |
|---|---|---|---|
| Administrator | admin@cinema.test | Admin@123 | كل حاجة: أفلام، فروع، قاعات، مواعيد، موظفين، كوبونات، تقارير |
| Cinema Manager | manager@cinema.test | Manager@123 | المواعيد والتقارير — **فرعه بس** (Downtown) |
| Box office (Counter) | counter@cinema.test | Counter@123 | بيع تذاكر من الشباك (كاش)، بحث عن حجز، إعادة إرسال تذاكر |
| Ticket Inspector | inspector@cinema.test | Inspector@123 | فحص QR عند الباب |
| Customer | customer@cinema.test | Customer@123 | الحجز والدفع وسجل الحجوزات |

كوبونات جاهزة: `CINEMA10` (خصم 10%) و `STUDENT25` (خصم 25%).

---

## 3) إيه اللي اتعمل بالظبط (مقابل أرقام المتطلبات في الوثيقة)

| # | المتطلب | الحالة |
|---|---|---|
| 1 | تسجيل ودخول، إيميل فريد، قفل الحساب بعد 5 محاولات لمدة 15 دقيقة، الموظفين بيتعملوا من الأدمن بس | ✅ |
| 2 | عرض Now Showing / Coming Soon، بحث بالاسم، فلترة بالنوع/اللغة/الفرع/التاريخ، رسالة واضحة لو مفيش نتائج | ✅ |
| 3 | صفحة الفيلم: الوصف، النوع، المدة، اللغة، التصنيف، البوستر، لينك التريلر، والمواعيد مجمّعة بالفرع والتاريخ | ✅ |
| 4 | إدارة الفروع (إضافة/تعديل/تعطيل) — ممنوع تعطيل فرع عليه حجوزات مؤكدة مستقبلية | ✅ |
| 5 | القاعات وتخطيط الكراسي (صف، رقم، Standard/VIP، ممر)، كرسي معطّل مايتباعش، وممنوع حذف كرسي عليه حجز مستقبلي | ✅ |
| 6 | إنشاء المواعيد مع رفض التعارض في نفس القاعة **مع فاصل 20 دقيقة تنظيف**، وتغيير/إلغاء الموعد بيتعامل مع الحجوزات | ✅ |
| 7 | خريطة كراسي (Available / Held / Sold / Blocked)، من 1 لـ 10 كراسي، واقتراح كراسي متجاورة في نفس الصف من غير عبور ممر | ✅ |
| 8 | حجز مؤقت 10 دقايق (قابل للتغيير من `config`)، عدّاد تنازلي، الكراسي كلها مع بعض أو مفيش، والإفراج التلقائي بعد انتهاء الوقت | ✅ |
| 9 | مراجعة الحجز قبل الدفع + كوبون خصم + رقم مرجعي فريد لكل حجز | ✅ |
| 10 | بوابة دفع خارجية (Sandbox هنا)، مفيش تخزين لبيانات الكارت، فشل الدفع مايعملش تذكرة، ومعالجة الـ callback المتكرر مرة واحدة بس | ✅ |
| 11 | تذكرة QR لكل كرسي + صفحة تذكرة قابلة للطباعة + إرسال بالإيميل (بيتسجل في لوج) | ✅ |
| 12 | فحص QR: تذكرة صالحة وغير مستخدمة، لنفس الفرع، من 30 دقيقة قبل العرض، وتتحول Used مرة واحدة بس | ✅ |
| 13 | سياسة الإلغاء: 100% قبل 24 ساعة، 50% من 2 لـ 24 ساعة، ممنوع أقل من ساعتين، و100% لو السينما غيّرت/ألغت العرض | ✅ |
| 14 | سجل الحجوزات (قادمة/سابقة) مع التذاكر والمدفوعات والاسترداد | ✅ |
| 15 | داشبورد الأدمن + صلاحيات حسب الدور + المدير بيشوف فرعه بس | ✅ |
| 16 | الموظف بيدور برقم الحجز أو التليفون، يبيع كاش، يبعت التذاكر تاني، ويلغي بنفس السياسة | ✅ |
| 17 | تقارير: مبيعات، إيرادات، استرداد، ونسبة إشغال لكل عرض + تصدير CSV | ✅ |

قواعد سلامة البيانات اللي في الوثيقة متحققة على مستوى الداتابيز نفسها:
- `BOOKING_SEAT.active_key` (عمود محسوب + UNIQUE) بيمنع وجود أكتر من صف Locked/Sold لنفس العرض والكرسي،
  وده اللي بيمنع بيع نفس الكرسي مرتين حتى لو اتنين ضغطوا في نفس اللحظة.
- كل عمليات الحجز والدفع والإلغاء جوّه Transaction، وأي فشل بيرجع كل حاجة زي ما كانت.
- جدول `payment_event` بيسجل كل callback من البوابة مرة واحدة بس.

---

## 4) شكل المشروع (نفس طبقات الوثيقة)

```
cinema/
├─ index.php              ← نقطة الدخول (Front Controller) + الراوتر
├─ .htaccess              ← روابط نظيفة (Pretty URLs)
├─ config/
│   ├─ config.php         ← بيانات الداتابيز + مدة الحجز + فاصل التنظيف + إعدادات البوابة
│   └─ routes.php         ← جدول الروابط
├─ app/
│   ├─ Core/              ← App, Router, DB (PDO), Auth, Csrf, View, Validator, Flash, Config
│   ├─ Controllers/       ← AuthController, MovieController, BookingController, PaymentController,
│   │                        TicketController, StaffController, AdminController, ReportController
│   ├─ Services/          ← AuthService, MovieService, ShowtimeService, SeatLockService, BookingService,
│   │                        PaymentService, TicketService, NotificationService, ReportService, CatalogService
│   ├─ Support/           ← QrCode (مولّد QR مكتوب من الصفر، من غير مكتبات) + helpers
│   └─ Views/             ← صفحات الموقع (PHP templates)
├─ assets/                ← CSS + JS + بوسترات (مفيش أي CDN، كله شغّال أوفلاين)
├─ database/
│   ├─ schema.sql         ← الجداول (13 جدول من الـ ERD + 2 جدول مساعدين)
│   ├─ seed.sql           ← بيانات تجريبية (مواعيدها دايمًا في المستقبل)
│   └─ jobs/expire_holds.php  ← وظيفة التنظيف (إفراج الحجوزات المنتهية)
├─ storage/mail/          ← الرسائل والإيميلات بتتسجل هنا
└─ tests/run_tests.php    ← 53 اختبار على قواعد النظام
```

---

## 5) حاجات مهمة تعرفها

- **بوابة الدفع:** الصفحة `gateway/...` هي بوابة Sandbox وهمية (فيها زرار Pay وزرار Failed) عشان تجرب
  السيناريوهات كلها من غير فلوس حقيقية. لو حبيت تحط بوابة حقيقية (Paymob مثلاً) بتتغير في
  `PaymentService::start()` و `handleResult()` بس، والباقي مايتغيرش.
- **الإيميل:** من غير SMTP، التذاكر بتتسجل في `storage/mail/notifications.log` وجدول `notification`.
  لو عايز يتبعت فعلاً، غيّر `mail.driver` لـ `mail` في `config/config.php`.
- **انتهاء الحجز المؤقت:** بيتحسب تلقائي أول ما حد يفتح خريطة الكراسي أو يحجز. ولو عايز تشغّله كوظيفة مجدولة:
  ```
  C:\xampp\php\php.exe C:\xampp\htdocs\cinema\database\jobs\expire_holds.php
  ```
- **القيم القابلة للتغيير** (مدة الحجز، فاصل التنظيف، أقصى عدد كراسي، سعر VIP، نافذة دخول الـ QR)
  كلها في `config/config.php` تحت `booking`.
- **الأسعار:** سعر الكرسي = `base_price` بتاع العرض، والـ VIP = السعر × 1.5 (قابل للتغيير).
- **الباسوردات** متخزنة بـ `password_hash()` (bcrypt)، وكل الاستعلامات Prepared Statements.

## 6) الاختبارات (اختياري)

فيه 53 اختبار على القواعد المهمة (قفل الحساب، تعارض الكراسي، انتهاء الحجز، الدفع المتأخر،
سياسة الاسترداد، تعارض المواعيد، الكوبونات، فحص QR...). التفاصيل في `tests/README.txt`.
