# Trendline — Subscription Management API

**Trendline (UAE) — Backend challenge:** REST API built with Laravel for JWT auth, dynamic subscription plans (billing cycles, multi-currency, trials), and a full subscription lifecycle with grace period and daily automation.

---

## الشرح بالعربية

### إنشاء مستخدم جديد

1. **عبر الـ API (موصى به):** `POST /api/v1/auth/register` مع `name`, `email`, `password`, `password_confirmation` — يعيد **JWT** مباشرة.
2. **عبر الـ seeder:** `php artisan db:seed` ينشئ مستخدمًا تجريبيًا (راجع `DatabaseSeeder`).
3. **عبر Tinker:** `php artisan tinker` ثم `User::factory()->create([...])`.

### المصادقة (JWT)

- **تسجيل:** `POST /api/v1/auth/register`
- **دخول:** `POST /api/v1/auth/login` (email + password)
- **الملف الشخصي:** `GET /api/v1/auth/profile` — يتطلب الهيدر: `Authorization: Bearer {access_token}`
- **خروج:** `POST /api/v1/auth/logout` — يفسّخ التوكن (يتطلب قائمة سوداء مفعّلة للـ cache)

بعد **Register** أو **Login** انسخ `access_token` إلى Postman (المتغير `access_token` يُحدَّث تلقائيًا إن وُجد سكربت الاختبار في المجموعة).

### ما الذي يفعله المشروع؟

- **إدارة الباقات:** خطط + أسعار بعدة عملات ودورات فوترة + `trial_days`.
- **الاشتراك:** المستخدم المسجّل يرسل **`plan_price_id` فقط** (يُربط الاشتراك بالمستخدم من التوكن).
- **دورة الحياة:** trialing → active ↔ past_due (سماح) → canceled؛ جدولة يومية عبر `subscriptions:process`.

### الدفع في التطوير

`PATCH .../subscriptions/{id}/billing` مع `next_charge_outcome`: `failure` | `success` أو `{}` لمسح التجاوز — لمحاكاة نجاح/فشل الشحنة بدون بوابة حقيقية.

---

## Requirements

- PHP 8.3+
- Composer
- MySQL / PostgreSQL / SQLite

## Setup

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret --force
php artisan migrate
php artisan db:seed
php artisan serve
```

`.env`: عيّن `JWT_SECRET` (يُملأ تلقائيًا بـ `jwt:secret`). للـ logout يُفضّل `CACHE_STORE` قيمة تدعم الـ blacklist (مثل `database` أو `redis` وليس `file` في بعض الإعدادات). اختبارات PHPUnit تضبط `CACHE_STORE=array` وتعمل مع الـ blacklist.

---

## HTTP API (`/api/v1`)

**عامة (بدون توكن):**

| Method | Endpoint | Description |
|--------|----------|-------------|
| POST | `/auth/register` | إنشاء حساب + إرجاع JWT |
| POST | `/auth/login` | دخول + JWT |
| GET | `/plans` | قائمة الباقات (`?active_only=1`) |
| GET | `/plans/{plan}` | تفاصيل باقة |

**محمية بـ `Authorization: Bearer {token}`:**

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/auth/profile` | بيانات المستخدم الحالي |
| POST | `/auth/logout` | إلغاء التوكن |
| POST | `/plans` | إنشاء باقة |
| PATCH/PUT | `/plans/{plan}` | تحديث باقة |
| DELETE | `/plans/{plan}` | حذف باقة |
| POST | `/plans/{plan}/prices` | إضافة سعر |
| GET | `/subscriptions` | اشتراكات المستخدم الحالي فقط (صفحات) |
| POST | `/subscriptions` | اشتراك: `plan_price_id` |
| GET | `/subscriptions/{subscription}` | تفاصيل (ملكية المستخدم) |
| POST | `/subscriptions/{subscription}/cancel` | إلغاء |
| POST | `/subscriptions/{subscription}/recovery-payment` | دفع أثناء past_due |
| PATCH | `/subscriptions/{subscription}/billing` | ضبط محاكاة الشحنة |

---

## Postman

1. استورد **`postman/Trendline-Subscription-API.postman_collection.json`**
2. المتغيرات: **`base_url`**, **`access_token`** (يُملأ بعد Login/Register عبر سكربت الاختبار)
3. **`plan_id`**, **`plan_price_id`**, **`subscription_id`** — حدّثها من ردود الـ API

كل طلب يحتوي **مثال استجابة (Example)** في تبويب **Examples** داخل Postman.

---

## Scheduler

```bash
php artisan subscriptions:process
# أو
php artisan schedule:work
```

---

## Tests

```bash
php artisan test
```

---

## License

MIT.
