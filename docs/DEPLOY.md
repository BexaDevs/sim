# نشر SimPing على cPanel (بدون Terminal)

الاستضافة: cPanel على الصب دومين **s.bexaplus.com**، فيها MySQL و Cron Jobs، بدون SSH.
النشر يتم تلقائيًا من GitHub Actions: أي push على فرع `main` يبني المشروع ويرفعه عبر **FTP**، ثم يرفع ملفًا صغيرًا اسمه `deploy/pending`. الكرون على السيرفر يشغّل كل دقيقة الأمر `simping:post-deploy`، فيرى الملف ويكمل النشر (migrations، الصلاحيات، أول أدمن، مفاتيح الإشعارات، الكاش) ثم يحذف الملف.

## الخطوات لمرة واحدة

### 1. قاعدة البيانات
من cPanel ← **MySQL® Databases**:
1. أنشئ قاعدة بيانات (مثلًا `user_simping`).
2. أنشئ مستخدمًا بكلمة سر قوية.
3. أضف المستخدم للقاعدة مع **ALL PRIVILEGES**.

### 2. مجلد المشروع والصب دومين
1. مجلد المشروع هو مجلد الصب دومين نفسه: `/home/<user>/s.bexaplus.com`.
2. من **Domains** (أو Subdomains) عدّل **Document Root** للصب دومين `s.bexaplus.com` إلى:
   `s.bexaplus.com/public`
   (لو ما قدرت تغيّره، اتركه على `simping`؛ ملف `.htaccess` في جذر المشروع يحوّل الطلبات إلى `public/`.)

### 3. إصدار PHP
من **MultiPHP Manager** اختر **PHP 8.2 أو أحدث** للصب دومين. فعّل الإضافات: `mbstring`, `openssl`, `curl`, `pdo_mysql`, `bcmath` أو `gmp`.

### 4. ملف ‎.env
على جهازك (داخل المشروع) ولّد مفتاح التطبيق:
```
php artisan key:generate --show
```
ثم أنشئ الملف `/home/<user>/s.bexaplus.com/.env` من File Manager بهذا المحتوى (عدّل القيم):
```
APP_NAME=SimPing
APP_ENV=production
APP_KEY=base64:...الناتج من الأمر السابق...
APP_DEBUG=false
APP_URL=https://s.bexaplus.com
APP_LOCALE=ar
APP_FALLBACK_LOCALE=en

LOG_CHANNEL=daily
LOG_LEVEL=warning

DB_CONNECTION=mysql
DB_HOST=localhost
DB_PORT=3306
DB_DATABASE=user_simping
DB_USERNAME=user_simping
DB_PASSWORD=...

SESSION_DRIVER=database
SESSION_SECURE_COOKIE=true
CACHE_STORE=database
QUEUE_CONNECTION=sync

SIMPING_ADMIN_EMAIL=you@example.com
SIMPING_ADMIN_PASSWORD=كلمة-سر-قوية
```
> **مهم:** بعد أول تسجيل دخول للوحة الإدارة، احذف سطر `SIMPING_ADMIN_PASSWORD` من `.env`.

### 5. SSL
من **SSL/TLS Status** شغّل **AutoSSL** للصب دومين وتأكد أنه صار أخضر. الإشعارات على الآيفون (Web Push) **لا تعمل بدون HTTPS**.

### 6. الكرون
من **Cron Jobs** أضف مهمة كل دقيقة (`* * * * *`):
```
/usr/local/bin/php /home/<user>/s.bexaplus.com/artisan schedule:run >> /dev/null 2>&1
```
مسار PHP يختلف حسب الاستضافة: خذه من صفحة **MultiPHP** (مثلًا `/opt/cpanel/ea-php83/root/usr/bin/php`).

الكرون وحده يشغّل كل شيء: إنهاء النشر، إعادة محاولة الإشعارات، تنبيهات انقطاع الجوال، تذكير انتهاء الاشتراك، مراقبة دفعات USDT، وتنظيف البيانات القديمة.

### 7. حساب FTP وأسرار GitHub
1. من **FTP Accounts** استخدم الحساب الرئيسي (يبدأ من `/home/<user>/`) أو أنشئ حسابًا مجلده الرئيسي هو `/home/<user>/`.
2. في مستودع GitHub ← **Settings ← Secrets and variables ← Actions** أضف:
   - `FTP_SERVER` (مثلًا `ftp.bexaplus.com`)
   - `FTP_USERNAME`
   - `FTP_PASSWORD`
3. الرفع يستخدم FTPS. لو الاستضافة لا تدعمه، غيّر `protocol: ftps` إلى `ftp` في `.github/workflows/deploy.yml`.

## كل نشر بعد ذلك
1. push على `main` ← GitHub Actions يبني ويرفع (أول مرة تأخذ وقتًا لأن `vendor` كامل يُرفع).
2. خلال دقيقة بعد انتهاء الرفع، الكرون يكمل النشر.
3. للتأكد: افتح `storage/logs/deploy.log` من File Manager. السطر الأخير يكون `OK <commit>`.
   - لو ظهر `FAILED`، الملف `deploy/pending` يبقى والكرون يعيد المحاولة كل دقيقة. اقرأ سبب الخطأ في نفس السطر وفي `storage/logs/laravel-*.log`.

## بعد أول نشر
1. ادخل `https://s.bexaplus.com/login` بحساب الأدمن.
2. **الإعدادات**: سعر الشهر، عنوان محفظة USDT (TRC20)، مفتاح TronGrid، عدد المستقبِلين لكل خط، رابط ملف APK.
3. مفاتيح الإشعارات (VAPID) تُنشأ تلقائيًا مرة واحدة. **لا تعِد إنشاءها** (`simping:vapid --force`) إلا للضرورة: كل المستقبِلين سيضطرون لتفعيل الإشعارات من جديد.

## أمان
- **المفتاح الخاص لمحفظة USDT لا يوضع على السيرفر أبدًا.** السيرفر يقرأ التحويلات الواردة فقط.
- السيرفر لا يرى نص الرسائل: يخزّن نصوصًا مشفّرة فقط، ويحذفها بعد التسليم أو بعد 7 أيام.
- مفتاح توقيع تطبيق أندرويد (APK) يبقى عندك فقط، مع نسخة احتياطية.
