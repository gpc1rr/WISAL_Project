# منصة وِصَـــال (WISAL) — ربطك بخدمات الحرم المكي الشريف

### WISAL — Connecting visitors with support services at the Grand Mosque in Makkah

> مشروع تخرج جامعي: منصة رقمية (موقع + تطبيق جوال) تربط قاصدي المسجد الحرام من معتمرين وزوار بمقدمي خدمات مساندة مؤهلين من أبناء مكة المكرمة.

**[English](#english) · [العربية](#arabic)**

<a name="english"></a>
## 🇬🇧 English

**WISAL** is a graduation project: a digital platform (website + mobile app) that connects visitors of the Grand Mosque in Makkah (pilgrims and Umrah performers) with qualified support-service providers from Makkah.

**Live:** [🌐 Website](https://wisal-project-weld.vercel.app) · [📱 App (web version)](https://wesal-app.alwaysdata.net/app/) · [⚙️ API](https://wesal-app.alwaysdata.net)

**Services:** guidance through Tawaf and Sa'i, elderly assistance (wheelchairs), translation (English, Urdu, Turkish and more), mobility help, and family / special-needs support.

**Features**
- **Visitors:** browse and filter services, book (date, time slot, meeting point), track or cancel bookings, private in-booking chat with image sharing, ratings, favorites, notifications
- **Service providers:** bookings dashboard, manage services, accept / confirm / complete bookings, bank-transfer details shown only after confirmation, notifications
- **Platform:** automatic suspension of providers whose average rating falls below 2, Arabic/English toggle, role-based menus and protected pages, contact form saved to the database, full RTL responsive UI
- **One backend for both:** the website and the app share the same PHP REST API and MariaDB database (sessions + CSRF protection, hashed passwords)

**Tech:** React 18 + TypeScript + Vite + Tailwind CSS (Vercel) · PHP 8 REST API (alwaysdata) · MariaDB · Flutter

**Team:** six students; Raghad Bandar Kamili handled the database, connecting the website and app to the API, hosting, and the in-booking chat.

---

<a name="arabic"></a>
## 🇸🇦 العربية

## 🔗 الروابط

| | الرابط |
|---|---|
| 🌐 **الموقع** | https://wisal-project-weld.vercel.app |
| ⚙️ **واجهة البرمجة (API)** | https://wesal-app.alwaysdata.net |
| 💻 **الكود** | https://github.com/gpc1rr/WISAL_Project |
| 📱 **التطبيق (نسخة الويب)** | https://wesal-app.alwaysdata.net/app/ |
| 📦 **تطبيق الجوال (APK)** | قسم **Releases** في هذا المستودع |

---

## 🌟 نظرة عامة

**وصال** تساعد زوار المسجد الحرام في الوصول لخدمات مساندة موثوقة:

- **المرافقة والإرشاد:** توجيه مسارات الطواف والسعي ومرافقة المعتمرين خلال المناسك.
- **مساعدة كبار السن:** مرافقتهم ومساعدتهم في الكراسي المتحركة والأدوار المخصصة.
- **الترجمة والمساعدة اللغوية:** للزوار الناطقين بالإنجليزية والأردية والتركية وغيرها.
- **المساعدة والتنقل:** توجيه التنقل بالعربات الكهربائية والجسور.
- **الدعم والمساندة:** مساندة العائلات والأطفال وذوي الاحتياجات الخاصة.

---

## ✨ مميزات المنصة

### للمستفيد (زائر الحرم)
- تصفح الخدمات والبحث والتصفية حسب التصنيف والسعر والتقييم.
- حجز خدمة (التاريخ والفترة ونقطة الالتقاء) ومتابعة حالة الحجز أو إلغاؤه.
- **محادثة خاصة** مع مقدم الخدمة داخل كل حجز لتنسيق الموعد ومكان اللقاء، مع **إرسال الصور** (مثل إيصال التحويل). الصور ما تنفتح إلا لطرفي الحجز.
- تقييم الخدمة بعد اكتمالها (من 1 إلى 5 مع تعليق).
- قائمة المفضلة، وتعديل الملف الشخصي.
- **الإشعارات:** جرس عليه رقم بعدد الإشعارات الجديدة، وصفحة لكل إشعارات الحجوزات.

### لمقدم الخدمة
- لوحة تحكم بالحجوزات الواردة.
- إضافة الخدمات وتعديلها وحذفها.
- قبول الحجوزات وتأكيدها وتسجيل إتمامها أو الاعتذار عنها.
- المحادثة مع المستفيد داخل الحجز، وتعديل الملف المهني.
- **بيانات التحويل البنكي:** يضيف مقدم الخدمة اسم البنك والآيبان في ملفه، وتظهر للمستفيد بعد تأكيد الحجز فقط.
- إشعارات بطلبات الحجز الجديدة والتقييمات، وصفحة **الدعم الفني** و**الأسئلة الشائعة** في القائمة.
- **الحظر التلقائي:** إذا صار عند مقدم الخدمة تقييمين أو أكثر ومتوسطها أقل من 2، يتوقف حسابه وتختفي خدماته تلقائياً.

### عام
- صفحة **"تواصل معنا"**: الرسائل تُحفظ في قاعدة البيانات وتصل لبريد الفريق `wesal.support.team@gmail.com`.
- **لغة العرض:** زر للتبديل بين العربية والإنجليزية في كل الصفحات.
- **القوائم حسب نوع الحساب:** الزائر والمستفيد ومقدم الخدمة كل واحد له قائمته (مثل التطبيق).
- **حماية الصفحات:** صفحات المستفيد لا يفتحها مقدم الخدمة والعكس، ومن لم يسجل دخوله ينتقل لصفحة الدخول.
- **صورة الحساب حسب الجنس:** يختار المستخدم جنسه عند التسجيل، وتظهر له صورة افتراضية مناسبة.
- واجهة عربية كاملة (RTL) ومتجاوبة مع الجوال.
- **جميع البيانات من قاعدة البيانات**، والموقع والتطبيق يستخدمان نفس الـ API ونفس القاعدة.

---

## 🏗️ البنية التقنية

```
        الموقع (React)  ──┐
                          ├──►  PHP API  ──►  قاعدة بيانات MariaDB
  التطبيق (Flutter)  ─────┘
```

| الجزء | التقنيات | الاستضافة |
|---|---|---|
| الموقع | React 18 + TypeScript + Vite + Tailwind CSS | Vercel |
| واجهة البرمجة (API) | PHP 8 (REST API + جلسات + حماية CSRF) | alwaysdata |
| قاعدة البيانات | MariaDB (MySQL) | alwaysdata |
| تطبيق الجوال | Flutter | ملف APK |

- الموقع يمرّر طلبات `/api/*` إلى الخادم عبر إعداد `vercel.json`، حتى تعمل جلسة تسجيل الدخول على نفس النطاق.
- كلمات المرور تُحفظ مشفّرة، وكل طلب يغيّر البيانات محمي برمز CSRF.

---

## 🔌 أهم نقاط الـ API

| الوظيفة | الطلب |
|---|---|
| تسجيل الدخول / الخروج | `POST /api/auth/login` · `POST /api/auth/logout` |
| تسجيل مستفيد / مقدم خدمة | `POST /api/auth/register/beneficiary` · `POST /api/auth/register/provider` |
| المستخدم الحالي / تعديل الملف | `GET /api/auth/me` · `PUT /api/auth/profile` |
| الخدمات | `GET/POST /api/services` · `GET/PUT/DELETE /api/services/{id}` |
| الحجوزات | `GET/POST /api/bookings` · `PATCH /api/bookings/{id}/status` |
| المحادثة | `GET/POST /api/bookings/{id}/messages` · `GET /api/bookings/{id}/messages/{msgId}/image` |
| المفضلة | `GET/POST /api/favorites` · `DELETE /api/favorites/{serviceId}` |
| التقييمات | `GET/POST /api/ratings` |
| الإشعارات | `GET /api/notifications` · `POST /api/notifications/read` |
| تواصل معنا | `POST /api/contact` |

> أي طلب `POST` أو `PUT` أو `PATCH` أو `DELETE` يحتاج الهيدر `X-CSRF-Token` (من `GET /api/auth/csrf`) مع كوكي الجلسة.

---

## 🗄️ قاعدة البيانات

ملف القاعدة الكامل: [`wisal_db.sql`](wisal_db.sql)، ومعه الإضافات اللي انطبقت بعده على قاعدة الخادم:
- [`backend/database/booking_messages.sql`](backend/database/booking_messages.sql): جدول المحادثة داخل الحجز.
- [`backend/database/gender_and_auto_ban.sql`](backend/database/gender_and_auto_ban.sql): خانة الجنس لمقدم الخدمة، وسبب إيقاف الحساب، و**Trigger** الحظر التلقائي (`trg_ratings_auto_ban`) اللي يشتغل بعد كل تقييم جديد.
- [`backend/database/chat_images.sql`](backend/database/chat_images.sql): خانات صور المحادثة.
- [`backend/database/bank_transfer.sql`](backend/database/bank_transfer.sql): خانات بيانات التحويل البنكي لمقدم الخدمة (اسم البنك، الآيبان، اسم صاحب الحساب).

أهم الجداول: `users` · `providers` · `services` · `bookings` · `booking_messages` · `ratings` · `favorites` · `notifications` · `contact_messages` · `languages` · `meeting_points`.

---

## 🚀 التشغيل على الجهاز

**المتطلبات:** Node.js 18 أو أحدث.

1. تثبيت الحزم:
   ```bash
   npm install
   ```
2. إنشاء ملف `.env.local` في المجلد الرئيسي:
   ```
   VITE_AUTH_MODE=real
   VITE_API_URL=http://localhost:5173
   ```
   (الموقع على الجهاز يمرّر طلبات `/api` للخادم تلقائياً عبر إعداد `vite.config`)
3. التشغيل:
   ```bash
   npm run dev
   ```
4. فتح الرابط: http://localhost:5173

---

## ☁️ النشر

- **الموقع:** أي `git push` على فرع `main` يُنشر تلقائياً على Vercel خلال دقيقة.
- **الـ API:** يعمل على خادم alwaysdata في المجلد `~/www/php_backend`، وإعدادات الاتصال بالقاعدة في ملف `config/hosting.env` على الخادم (غير مرفوع على GitHub لأنه يحتوي كلمات سر).
- مجلد `backend` في هذا المستودع مطابق للنسخة الشغّالة على الخادم (`src/` و`public/index.php`).

---

## 👥 الحسابات

لا توجد كلمات مرور تجريبية ثابتة. يمكن إنشاء حساب **مستفيد** أو **مقدم خدمة** مباشرة من صفحة "انضم إلينا" في الموقع أو التطبيق.

---

## 📁 هيكلية الموقع

```text
src/
├── app/                  # الموجهات (routes) والتطبيق الرئيسي
├── components/           # المكونات المشتركة (ui, layout, shared)
├── features/
│   ├── home/             # الصفحة الرئيسية
│   ├── authentication/   # الدخول والتسجيل
│   ├── services/         # دليل الخدمات وتفاصيل الخدمة
│   ├── bookings/         # نافذة الحجز
│   ├── chat/             # المحادثة داخل الحجز
│   ├── ratings/          # نافذة التقييم
│   ├── beneficiary/      # بوابة المستفيد
│   ├── provider/         # بوابة مقدم الخدمة
│   ├── notifications/    # صفحة الإشعارات
│   └── pages/            # عن وصال، كيف تعمل، تواصل معنا، الشروط، الخصوصية
├── data/
│   ├── api/              # دالة الاتصال الموحّدة بالـ API
│   ├── repositories/     # المستودعات (auth, service, booking, rating, message, notification)
│   └── mocks/            # بيانات الوضع التجريبي فقط
├── i18n/                 # لغة العرض (العربية / English) وقاموس الترجمة
├── hooks/                # useAuth, useToast, useNotifications
├── types/                # تعريفات TypeScript
└── utils/                # أدوات مساعدة وتنسيقات
backend/
├── src/                  # كود الـ PHP API (Auth, Services, Bookings, Engagement, Messages, Contact...)
├── public/index.php      # نقطة الدخول وتوجيه الطلبات
└── database/             # ملفات SQL الإضافية
```

---

## 👩‍💻 فريق العمل

مشروع تخرج لفريق من ست طالبات:

- **رغد بندر كاملي**: قاعدة البيانات، وربط الموقع والتطبيق بالـ API، والاستضافة، والمحادثة داخل الحجز
- غلا حسن السهلي
- فاطمه عبدالله عسيري
- ياسمين محمد العتيبي
- البندري سلطان المالكي
- ريتاج صالح الحارثي

---

## 📜 التوثيق

- [دليل الميزات](docs/FRONTEND_FEATURES.md)
- [تقرير الجودة والاختبارات](docs/QA_REPORT.md)

---
© 2026 منصة وصال — مكة المكرمة.
