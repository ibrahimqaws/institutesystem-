<div align="center">

# 🎓 نظام إدارة المعهد
### Institute Management System

منصة ويب عربية (RTL) متكاملة لإدارة المعاهد التعليمية: **الكورسات والمجموعات، الحضور والدرجات، الأقساط والرواتب والمصاريف، والتقارير المالية**، بثلاث لوحات مستقلة للمدير والمدرس والطالب.

![Laravel](https://img.shields.io/badge/Laravel-12-FF2D20?logo=laravel&logoColor=white)
![Inertia](https://img.shields.io/badge/Inertia.js-2-9553E9?logo=inertia&logoColor=white)
![Vue](https://img.shields.io/badge/Vue-3-4FC08D?logo=vuedotjs&logoColor=white)
![Tailwind](https://img.shields.io/badge/Tailwind_CSS-3-06B6D4?logo=tailwindcss&logoColor=white)
![Vite](https://img.shields.io/badge/Vite-7-646CFF?logo=vite&logoColor=white)
![PostgreSQL](https://img.shields.io/badge/PostgreSQL-336791?logo=postgresql&logoColor=white)
![PHP](https://img.shields.io/badge/PHP-8.2+-777BB4?logo=php&logoColor=white)
![RTL](https://img.shields.io/badge/UI-Arabic%20RTL-2F8A4F)

</div>

---

## 📑 المحتويات
- [نظرة عامة](#-نظرة-عامة)
- [المزايا حسب الدور](#-المزايا-حسب-الدور)
- [التقنيات](#-التقنيات)
- [البدء السريع](#-البدء-السريع)
- [الإعداد قبل الإنتاج](#️-الإعداد-قبل-الإنتاج)
- [الأدوار والأمان](#-الأدوار-والأمان)
- [خريطة حالات الاستخدام](#️-خريطة-حالات-الاستخدام)
- [القرارات المعمارية](#️-القرارات-المعمارية)
- [نظام التصميم](#-نظام-التصميم)
- [هيكل المشروع](#-هيكل-المشروع)
- [الاختبارات](#-الاختبارات)
- [خارج النطاق](#-خارج-النطاق)
- [English Summary](#-english-summary)

---

## 🔎 نظرة عامة

يغطي النظام دورة العمل الكاملة للمعهد في تطبيق واحد: المدير يهيّئ الكورسات والقاعات والمجموعات ويدير الأموال، المدرس يتابع طلابه (حضور، درجات، مواد، ملاحظات)، والطالب يسجّل في الكورسات ويتابع جدوله ودرجاته وسجله المالي.

- **نطاق منضبط:** النظام محصور حصراً في حالات الاستخدام **UC-01 … UC-20**؛ أي ميزة خارجها غير مدعومة عمداً (انظر [خارج النطاق](#-خارج-النطاق)).
- **واجهة عربية أصلية:** RTL كامل، خط Cairo، وخصائص CSS منطقية (`start/end`) بدل اليمين/اليسار.
- **تغطية اختبارية:** اختبارات Feature لحالات الاستخدام ولمصفوفة الصلاحيات.

## ✨ المزايا حسب الدور

### 👨‍💼 المدير
| المجال | الوظائف |
|---|---|
| **المستخدمون** | إضافة/تعديل/تعطيل حسابات الطلاب والمدرسين والموظفين (UC-02) |
| **القاعات والكورسات** | إدارة القاعات والمختبرات، والكورسات (السعر، الساعات) (UC-03/04) |
| **المجموعات** | ربط المجموعة بالكورس والمدرس والقاعة والتوقيت، ومراجعة طلبات التسجيل (UC-05) |
| **المالية** | الأقساط والمدفوعات مع **سند قبض** قابل للطباعة، المصاريف مع **سند صرف**، الرواتب (UC-06/07/08) |
| **التقارير** | لوحة إحصاءات وتقرير مالي برسوم بيانية (إيرادات، مصاريف، أرباح، نسب غياب) (UC-09) |

### 👨‍🏫 المدرس
- جدول أسبوعي لمجموعاته مع تمييز اليوم الحالي (UC-10).
- رصد الحضور والغياب والتأخر بتاريخ يُختار (UC-11).
- إدخال وتعديل وحذف الدرجات (UC-12).
- رفع المواد التعليمية والواجبات لكل مجموعة (UC-13).
- ملاحظات أكاديمية وسلوكية على الطلاب (UC-14).
- **لا يصل إلا لمجموعاته وطلابه.**

### 👨‍🎓 الطالب
- استعراض الكورسات المتاحة والتسجيل الأولي (UC-15).
- جدوله الأسبوعي، سجل حضوره، درجاته، وسجله المالي (UC-16 … 18، 20).
- تنزيل المواد عبر مسار محمي يتحقق من تسجيله (UC-19).
- **لا يرى إلا بياناته.**

## 🧰 التقنيات

| الطبقة | الأداة |
|---|---|
| الخادم | Laravel 12 · PHP 8.2+ · Sanctum · Ziggy |
| الواجهة | Vue 3 (Composition API) · Inertia.js 2 · Chart.js / vue-chartjs |
| التنسيق | Tailwind CSS 3 · خط Cairo · RTL |
| البناء | Vite 7 |
| قاعدة البيانات | PostgreSQL (الاختبارات على SQLite في الذاكرة) |
| الجودة | PHPUnit 11 · Laravel Pint |

## 🚀 البدء السريع

**المتطلبات:** PHP ‏8.2+ (مع `pdo_pgsql`، و`pdo_sqlite` للاختبارات) · Composer · Node 20+ · PostgreSQL

```bash
cp .env.example .env            # عبّئ DB_* (و MAIL_* لاستعادة كلمة المرور فعلياً)
composer install
php artisan key:generate
php artisan migrate
php artisan db:seed             # قاعات + كورسات + 5 مدرسين + 25 طالباً + مجموعات + مدفوعات + حضور + درجات + رواتب (آمن لإعادة التشغيل)
php artisan storage:link
npm install && npm run build    # أو: npm run dev أثناء التطوير
php artisan serve
```

ثم افتح `http://127.0.0.1:8000`.

> للتطوير بأمر واحد (خادم + طابور + سجلات + Vite): `composer dev`

**الحسابات التجريبية** — كلمة المرور لجميعها `password`:

| الدور | البريد |
|---|---|
| مدير | `admin@institute.com` |
| مدرس | `teacher@institute.com` |
| طالب | `student@institute.com` |

> ⚠️ غيّر كلمات المرور فوراً في أي بيئة غير تجريبية.

## ⚙️ الإعداد قبل الإنتاج

- [ ] `APP_ENV=production` و`APP_DEBUG=false` وكلمة سر جديدة لقاعدة البيانات.
- [ ] `config/app.php` ← `timezone` (الافتراضي `UTC`، ويؤثر على الجداول والحضور).
- [ ] رمز العملة: `resources/js/Components/Admin/ui.js` (الدالة `money`).
- [ ] خط Cairo يُحمَّل من fonts.bunny.net؛ للعمل دون إنترنت نزّله محلياً.
- [ ] إعدادات `MAIL_*` الحقيقية (الافتراضي `log`).
- [ ] تغيير/حذف الحسابات التجريبية.
- [ ] المواد التعليمية تُخزَّن في القرص الخاص `storage/app/private/materials` وتُنزَّل عبر مسار محمي فقط (لا تجعله عاماً).

## 🔐 الأدوار والأمان

| الدور | البادئة | الحماية |
|---|---|---|
| مدير | `/admin/*` | `role:admin` |
| مدرس | `/teacher/*` | `role:teacher` — لا يصل إلا لمجموعاته وطلابه |
| طالب | `/student/*` | `role:student` — لا يرى إلا بياناته |

- `EnsureRole`: يحصر كل مجموعة مسارات في دورها، و`/dashboard` يوجّه كل مستخدم إلى لوحته.
- `EnsureUserIsActive`: الحساب المعطّل يُخرَج من جلسته فوراً.
- `SecurityHeaders`: ترويسات أمان على الاستجابات.
- **لا يوجد تسجيل ذاتي:** الحسابات تُنشأ من لوحة المدير فقط.
- تنزيل المواد يتحقق من أن الطالب مسجّل فعلاً في مجموعة المادة.
- مصفوفة الصلاحيات مختبرة في `tests/Feature/Security/RoleMatrixTest.php`.

## 🗺️ خريطة حالات الاستخدام

| UC | الوصف | المسارات (الاسم) | الاختبار |
|---|---|---|---|
| 01 | الدخول وإدارة الحساب | `login`, `logout`, `profile.*`, `password.*` | `Auth/*`, `ProfileTest`, `Security/RoleMatrixTest` |
| 02 | إدارة المستخدمين | `admin.users.*` | `UseCases/AdminUseCasesTest`, `Admin/AdminPanelTest` |
| 03 | القاعات والمختبرات | `admin.classrooms.*` | `UseCases/AdminUseCasesTest` |
| 04 | الكورسات | `admin.courses.*` | `UseCases/AdminUseCasesTest` |
| 05 | المجموعات والتسجيل | `admin.batches.*`, `admin.enrollments.*` | `UseCases/AdminUseCasesTest`, `Admin/AdminPanelTest` |
| 06 | الأقساط والمدفوعات | `admin.payments.*` | `UseCases/AdminUseCasesTest`, `Admin/AdminPanelTest` |
| 07 | رواتب الكادر | `admin.payrolls.*` | `Admin/AdminPanelTest` |
| 08 | المصاريف العامة | `admin.expenses.*` | `UseCases/AdminUseCasesTest` |
| 09 | التقارير والإحصاءات | `admin.dashboard`, `admin.financial.report` | `UseCases/AdminUseCasesTest` |
| 10 | جدول المدرس | `teacher.dashboard` | `Teacher/TeacherPanelTest` |
| 11 | الحضور والغياب | `teacher.attendance.*` | `Teacher/TeacherPanelTest` |
| 12 | العلامات | `teacher.grades.*` | `Teacher/TeacherPanelTest` |
| 13 | المواد والواجبات | `teacher.materials.*` | `Teacher/TeacherPanelTest` |
| 14 | الملاحظات | `teacher.notes.*` | `Teacher/TeacherPanelTest` |
| 15 | الكورسات والتسجيل الأولي | `student.courses.*` | `Student/StudentPanelTest` |
| 16–18، 20 | الجدول، الحضور، العلامات، السجل المالي | `student.dashboard` | `Student/StudentPanelTest` |
| 19 | تحميل المواد | `student.materials.download` | `Student/StudentPanelTest` |

## 🏛️ القرارات المعمارية

- **التسجيل:** جدول `enrollments` هو المصدر الوحيد (`pending | active | dropped | completed`).
- **الرصيد المالي** = سعر الكورس − مجموع الدفعات (`Enrollment::remaining()`).
- **الرواتب:** يتم الصرف داخل معاملة قاعدة بيانات وينشئ مصروفاً مقفلاً بتصنيف `salary`؛ لا يُعدَّل ولا يُحذف من شاشة المصاريف.
- **سلامة البيانات:** حذف السجلات المرتبطة بالمال أو الدراسة ممنوع (الحل: التعطيل أو تغيير الحالة) لأن مفاتيح الحذف المتتالي كانت ستمسحها.
- **الواجهة:** صفحات Inertia تعتمد على أصناف مشتركة (`Components/Admin/ui.js`: الجداول والأزرار والشارات) لضمان اتساق التصميم.

## 🎨 نظام التصميم

واجهة مستوحاة من قالب **EduLe** التعليمي: خلفية فاتحة، أخضر أساسي، بطاقات بيضاء بحدود رفيعة وظل ناعم.

| العنصر | القيمة |
|---|---|
| اللون الأساسي | `edu-600` `#2F8A4F` (الأزرار والتمييز) · hover: `edu-700` |
| الخلفيات | الصفحة `edu-50` · الأقسام والأشرطة `edu-100` |
| النص | العناوين `ink` · الثانوي `ink-muted` (تباين ≥ 4.5 على خلفيات `edu`) |
| التمييز | `sun` `#F5B301` · الشريط العلوي `topbar` |
| الشكل | البطاقات `rounded-card` (14px) · الظل `shadow-card` / `shadow-pop` |
| الخط | Cairo مع بدائل النظام |

الأصناف المشتركة (أزرار، حقول، جداول، شارات `chip()`) في `resources/js/Components/Admin/ui.js`، وتعريف الألوان في `tailwind.config.js`، والعناصر المخصصة (`.edu-underline`, `.edu-bar`) في `resources/css/app.css`. تفاصيل التحويل في `docs/UI_REDESIGN_HANDOFF.md`.

## 📂 هيكل المشروع

```
app/
├── Http/Controllers/{Admin,Teacher,Student,Auth}/   وحدات التحكم حسب الدور
├── Http/Middleware/                                  EnsureRole · EnsureUserIsActive · SecurityHeaders
└── Models/                                           User, Course, Batch, Classroom, Enrollment,
                                                      Payment, Expense, Payroll, Attendance,
                                                      Grade, Material, StudentNote
database/{migrations,seeders}/                        المخطط + بيانات تجريبية
resources/js/
├── Layouts/                                          PanelLayout (غلاف اللوحات)
├── Components/                                       مكوّنات مشتركة + Admin/ui.js
└── Pages/{Admin,Teacher,Student,Auth,Profile}/       صفحات Inertia
routes/web.php                                        المسارات مرتبطة بأرقام UC
tests/Feature/{Admin,Teacher,Student,Auth,Security,UseCases}/
docs/                                                 تقرير التحقق وتسليم إعادة التصميم
```

## 🧪 الاختبارات

```bash
php artisan test        # أو: composer test
./vendor/bin/pint       # تنسيق الشيفرة
```

تعمل على SQLite في الذاكرة (`phpunit.xml`) ولا تحتاج `npm run build` (`TestCase` يعطّل Vite). لاختبار السلوك على PostgreSQL الحقيقي غيّر `DB_CONNECTION`/`DB_DATABASE` في `phpunit.xml` إلى قاعدة اختبار **منفصلة**.

## 🚫 خارج النطاق

غير مبنية عمداً: تصدير التقارير CSV/PDF، تقرير غياب لكل طالب، تسليم الواجبات من الطالب، سند قبض للطالب، حذف الحساب الذاتي، التسجيل الذاتي، الذكاء الاصطناعي، الصفحات العامة.

## 🌍 English Summary

An Arabic-first (RTL) **institute management system** built with **Laravel 12, Inertia 2, Vue 3, Tailwind 3 and PostgreSQL**. It provides three role-based panels — **Admin** (users, courses, classrooms, batches, payments with printable receipts, expenses, payroll, financial reports), **Teacher** (schedule, attendance, grades, materials, notes) and **Student** (course registration, schedule, attendance, grades, finances, protected material downloads).

```bash
cp .env.example .env && composer install && php artisan key:generate
php artisan migrate --seed && php artisan storage:link
npm install && npm run build && php artisan serve
```

Demo accounts (password `password`): `admin@institute.com`, `teacher@institute.com`, `student@institute.com`. Run the test suite with `php artisan test`.

## 📄 الرخصة

MIT — كما هو محدّد في `composer.json`.
