# Library API: دليل الفرونت

واجهة REST لتطبيق استعارة الكتب. الرابط الأساسي: `http://<IP>:8000/api`

## 1. قواعد عامة

- كل طلب لازم معه `Accept: application/json`.
- الطلبات المحمية معها `Authorization: Bearer <token>`.
- اللغة: `Accept-Language: ar` أو `en`. الافتراضي عربي. الرسائل والأخطاء ترجع باللغة المطلوبة.
- النجاح: الكائن الواحد والقوائم داخل `{ "data": ... }`. والقوائم المرقّمة معها `links` و`meta`.
- الأخطاء: `{ "message": "..." }`، وأخطاء التحقق (422): `{ "message": "...", "errors": { "field": ["..."] } }`.
- رموز الحالة: `401` غير مسجّل دخول، `403` ممنوع (أو الهاتف غير مؤكَّد)، `404` غير موجود، `422` بيانات غير صالحة، `429` طلبات كثيرة.
- الأدوار: `owner` (صاحب المكتبة) و`borrower` (المستعير). التسجيل ينشئ دائماً `borrower`.

## 2. التسجيل والتحقق من رقم الهاتف (إجباري)

رقم الهاتف بالصيغة `09xxxxxxxx` (10 أرقام).

1. `POST /register` مع `name` و`phone` و`password` (6 أحرف على الأقل).
   النتيجة `201`: `{ message, user, requires_verification: true }` **بدون token**، ويُرسل رمز من 6 أرقام بـ SMS.
2. `POST /otp/verify` مع `phone` و`code` (و`fcm_token` اختياري).
   النتيجة `200`: `{ user, token }`. الرمز صالح 5 دقائق، و5 محاولات خاطئة تبطله (422 `errors.code`).
3. `POST /otp/resend` مع `phone`. رمز واحد كل دقيقة لكل رقم (`429` بعدها). الجواب `200` نفسه لأي رقم.
4. `POST /login` مع `phone` و`password` (و`fcm_token` اختياري).
    - بيانات صحيحة ومؤكَّد: `200` `{ user, token }`.
    - بيانات صحيحة وغير مؤكَّد: `403` `{ message, requires_verification: true }` ويُرسل رمز جديد، والتطبيق يفتح شاشة إدخال الرمز.
    - بيانات خاطئة: `401` برسالة واحدة (لا نكشف إذا الرقم مسجّل).
5. `POST /logout` يلغي الـ token الحالي ويمسح رمز الجهاز.

أثناء التطوير: إذا `OTP_DEBUG=true` بالسيرفر، تحتوي ردود `register` و`resend` و`login (403)` على `debug_code` لأنو الـ SMS الحقيقي غير مفعّل. بالتسليم النهائي يكون `false`.

## 3. الإشعارات (Push) واللغة

- أرسل `fcm_token` (رمز الجهاز من Firebase) مع `login` و`otp/verify`. يُحفظ لحساب واحد فقط (آخر من سجّل دخول على الجهاز) ويُمسح عند `logout`.
- `PUT /locale` مع `{ "locale": "ar" | "en" }` يحفظ لغة الإشعارات. وتُحفظ تلقائياً مع `login` و`otp/verify` من هيدر `Accept-Language`.
- قائمة الإشعارات داخل التطبيق: `GET /notifications` (15 بالصفحة)، و`PATCH /notifications/{id}/read` للقراءة.
- أنواع الإشعارات (`type`): `new_order` (للمالك)، `return_reminder` و`return_due_today` و`return_overdue` (للمستعير).

## 4. الـ Endpoints

| الطريقة | المسار                     | من يستخدمه                      | ملاحظات                                                               |
| ------- | -------------------------- | ------------------------------- | --------------------------------------------------------------------- |
| POST    | `/register`                | الجميع                          | يرسل OTP                                                              |
| POST    | `/otp/verify`              | الجميع                          | يرجّع token                                                           |
| POST    | `/otp/resend`              | الجميع                          | رمز كل دقيقة                                                          |
| POST    | `/login`                   | الجميع                          |                                                                       |
| POST    | `/logout`                  | مسجّل                           |                                                                       |
| GET     | `/user`                    | مسجّل                           | يرجع المستخدم مباشرة (بدون `data`)                                    |
| PUT     | `/locale`                  | مسجّل                           | `ar` أو `en`                                                          |
| GET     | `/categories`              | مسجّل                           |                                                                       |
| POST    | `/categories`              | owner                           | `name`                                                                |
| GET     | `/books`                   | مسجّل                           | `?category_id=&search=&page=` (10 بالصفحة)                            |
| GET     | `/books/{id}`              | مسجّل                           |                                                                       |
| POST    | `/books`                   | owner                           | `title`, `category_id`, `author`, `quantity`, `price`, `description?` |
| PATCH   | `/books/{id}`              | owner                           | أي حقل                                                                |
| GET     | `/favorites`               | مسجّل                           |                                                                       |
| POST    | `/favorites/{book}`        | مسجّل                           | بدون تكرار                                                            |
| DELETE  | `/favorites/{book}`        | مسجّل                           |                                                                       |
| POST    | `/orders`                  | borrower                        | انظر أدناه                                                            |
| GET     | `/orders`                  | مسجّل                           | المستعير طلباته، والمالك كل الطلبات. `?status=`                       |
| GET     | `/orders/{id}`             | صاحب الطلب أو owner             |                                                                       |
| PATCH   | `/orders/{id}/status`      | owner، والمستعير فقط `received` | `status`                                                              |
| PATCH   | `/orders/{id}/payment`     | owner                           | `payment_status`                                                      |
| GET     | `/notifications`           | مسجّل                           |                                                                       |
| PATCH   | `/notifications/{id}/read` | مسجّل                           |                                                                       |
| GET     | `/reports/borrowed-books`  | مسجّل                           | `?from=YYYY-MM-DD&to=YYYY-MM-DD`                                      |
| GET     | `/reports/orders`          | مسجّل                           | نفس المدى                                                             |

## 5. الطلبات

إنشاء طلب (`POST /orders`):

```json
{
    "location": "Damascus, Mazzeh",
    "payment_info": "Cash on delivery",
    "items": [{ "book_id": 1, "quantity": 1, "return_date": "2027-02-01" }]
}
```

- `return_date` لكل كتاب، بعد تاريخ اليوم، بالصيغة `YYYY-MM-DD`.
- لا تُرسل أرقام بطاقات بـ `payment_info` (يُرفض).
- الحالات بالترتيب فقط: `preparing` ثم `sent` ثم `received` ثم `returned`، والدفع `unpaid` أو `paid`.
- عند الانتقال لـ `sent` تنقص كميات الكتب تلقائياً، وعند `returned` تعود.
- إذا كمية كتاب غير كافية يرجع `422` على `items.N.quantity`، ولا يُحفظ شي من الطلب.

## 6. تشغيل السيرفر (للفريق)

```
composer install
copy .env.example .env      (ثم ضبط قاعدة البيانات)
php artisan key:generate
php artisan migrate --seed
php artisan serve --host=0.0.0.0 --port=8000
php artisan queue:work       (إشعار الطلب الجديد)
php artisan schedule:work    (تذكير الإرجاع، الساعة 09:00)
```

حسابات تجريبية:
المالك `0900000001` / `owner123` owner
المستعير `0900000002` / `borrower123` Test Borrower (عنده 3 طلبات ومفضلة وتذكير)
Sara Ahmad `0900000003` / `borrower123` Borrower
Omar Khaled `0900000004` / `borrower123` borrower (عنده كتاب متأخر)
Lina Hassan `0900000005` / `borrower123` borrower
`0900000099` / `unverified123` غير مؤكَّد: login بيرجع 403 ثم otp/verify
.
إعدادات `.env` المهمة: `OTP_DEBUG` (false بالتسليم)، `SMS_DRIVER=log`، `PUSH_DRIVER=log|fcm`، `FIREBASE_CREDENTIALS` (مسار ملف Firebase JSON، ولا يُرفع على GitHub).
