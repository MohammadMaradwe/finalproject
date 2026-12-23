# Employee Management System (EMS) API

نظام إدارة موظفين (RESTful API) مبني بـ **Laravel 13** مع **MySQL** و **Eloquent ORM** و **Sanctum** للمصادقة.

---

## المتطلبات / Requirements
- PHP 8.4+
- Composer
- MySQL 8.x

## التنصيب / Setup

```bash
# 1) تنصيب الحزم
composer install

# 2) نسخ ملف البيئة وتوليد المفتاح
cp .env.example .env
php artisan key:generate

# 3) اضبط بيانات قاعدة البيانات في .env ثم شغّل:
php artisan migrate --seed

# 4) تشغيل السيرفر
php artisan serve
```

السيرفر بيشتغل على: `http://127.0.0.1:8000`
كل الـ endpoints تبدأ بـ `/api`.

### إعداد قاعدة البيانات (.env)
```
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=ems_db
DB_USERNAME=root
DB_PASSWORD=
```

> **تشغيل MySQL:** على هذا الجهاز تم تنصيب MySQL 8.4 كنسخة محمولة (portable) تعمل كـ process وليس كخدمة Windows. لتشغيل السيرفر شغّل الملف **`start-mysql.bat`** (خلّي النافذة مفتوحة) ثم بتاني نافذة شغّل `php artisan serve`. قاعدة `ems_db` موجودة والمستخدم `root` بدون باسورد.
> إذا بدك تعمله خدمة دائمة لاحقًا: `mysqld --install` (بصلاحيات أدمن).

---

## المستخدمون التجريبيون / Seeded users
كلمة المرور لكلهم: `password`

| الدور | الإيميل |
|------|---------|
| admin | `admin@ems.test` |
| manager | `manager@ems.test` |
| employee | `employee@ems.test` |

---

## المصادقة / Authentication
- `POST /api/login` → بترجع `token` (Bearer).
- أرسل الـ token بكل طلب: هيدر `Authorization: Bearer <token>`.
- دايمًا أرسل هيدر `Accept: application/json`.
- عند تسجيل الدخول بينكتب في اللوج الرسالة المطلوبة: **"we are logged in to the EMS OSP"** (`storage/logs/laravel.log`).

## الأدوار والصلاحيات / Roles
- **admin:** كل شي (إدارة المستخدمين + الأقسام + كل العمليات).
- **manager:** إدارة الموظفين والرواتب، الموافقة/الرفض على الإجازات، التقارير.
- **employee:** عرض بروفايله، تقديم إجازة، تسجيل حضور (check-in/out).

---

## الـ Endpoints

### Auth
| Method | Path | الصلاحية |
|--------|------|----------|
| GET | `/api` | عام (معلومات/health) |
| POST | `/api/login` | عام (throttle: 10 محاولات/دقيقة) |
| POST | `/api/logout` | أي مستخدم |
| GET | `/api/me` | أي مستخدم |

### Users (admin)
`GET /api/users` · `POST /api/users` · `GET /api/users/{id}` · `PUT /api/users/{id}` · `DELETE /api/users/{id}`
بحث وفلترة: `?search=&role=&status=`

### Departments
`GET /api/departments` · `GET /api/departments/{id}` (أي مستخدم)
`POST /api/departments` · `PUT /api/departments/{id}` · `DELETE /api/departments/{id}` (admin)
تعيين مدير للقسم عبر الحقل `manager_id`.

### Employees
`GET /api/employees` · `GET /api/employees/{id}` (أي مستخدم)
`POST /api/employees` · `PUT /api/employees/{id}` · `DELETE /api/employees/{id}` (admin/manager)
بحث وفلترة متقدمة: `?search=&department_id=&role=&job_title=`

### Salaries (admin/manager)
`GET /api/salaries` · `POST /api/salaries` · `GET /api/salaries/{id}` · `PUT /api/salaries/{id}` · `DELETE /api/salaries/{id}`
`net_salary` محسوب عبر Eloquent Accessor = amount + bonuses − deductions.

### Leaves
`GET /api/leaves` (الموظف بيشوف إجازاته فقط) · `POST /api/leaves` (تقديم) · `GET /api/leaves/{id}` · `DELETE /api/leaves/{id}`
`PATCH /api/leaves/{id}/review` (admin/manager) — body: `{ "status": "approved" | "rejected" }`
فلترة: `?status=pending|approved|rejected`

### Attendance
`POST /api/attendance/check-in` · `POST /api/attendance/check-out` · `GET /api/attendance`
فلترة: `?employee_id=&date=&from=&to=&status=`

### Reports (admin/manager)
`GET /api/reports/overview` · `GET /api/reports/departments` · `GET /api/reports/salaries` · `GET /api/reports/attendance` · `GET /api/reports/leaves`

---

## الاختبارات / Tests
اختبارات **Feature** (PHPUnit) تغطّي: المصادقة والأدوار، إدارة المستخدمين، الموظفين (بحث/فلترة)، الأقسام، الرواتب (مع الـ accessor)، الإجازات (تقديم/موافقة)، الحضور، والتقارير.
تشتغل على قاعدة **SQLite in-memory** فما بتأثّر على قاعدة التطوير.

```bash
php artisan test
```
> النتيجة: **33 passed / 73 assertions**. الـ factories موجودة بـ `database/factories`.

## Postman
استورد الملف `EMS.postman_collection.json`.
- شغّل **Auth → Login (admin)** أول إشي — بينحفظ الـ token تلقائيًا بمتغير `{{token}}`.
- باقي الطلبات بتستخدمه تلقائيًا.

---

## المميزات المطبّقة / Features
- ✅ Authentication & Authorization بالأدوار (admin/manager/employee) عبر Sanctum + middleware مخصص.
- ✅ User Management (CRUD) للأدمن.
- ✅ Employee CRUD.
- ✅ Department Management + تعيين مدير + ربط الموظفين.
- ✅ Salary Management (amount, bonuses, deductions, net via Accessor).
- ✅ Leave Management (تقديم / موافقة / رفض + حالات).
- ✅ Attendance Tracking (check-in / check-out + حالة الحضور).
- ✅ Reporting & Analytics.
- ✅ Search & Filtering متقدمة.
- ✅ Data Validation (Form Requests) + Error Handling موحّد (JSON).
- ✅ Logging للعمليات المهمة + Eloquent Accessors.
