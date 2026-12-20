# نشر SimPing على cPanel (بدون Terminal)

الاستضافة: cPanel على الصب دومين **s.bexaplus.com**، فيها MySQL و Cron Jobs، بدون SSH.
النشر تلقائي بالسحب، بدون FTP: أي push على فرع `main` يجعل GitHub Actions يبني نسخة جاهزة (artifact اسمه `simping-build`). الكرون على السيرفر يشغّل كل دقيقة `simping:pull-deploy`، فيسأل GitHub بتوكن **قراءة فقط** إن كانت هناك نسخة جديدة، ينزّلها ويفكّها ويكتب `deploy/pending`. بعدها `simping:post-deploy` يكمل النشر (migrations، الصلاحيات، أول أدمن، مفاتيح الإشعارات، الكاش) ثم يحذف الملف. لا توجد أي بيانات دخول للسيرفر على GitHub.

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
من **MultiPHP Manager** اختر **PHP 8.2 أو أحدث** للصب دومين. فعّل الإضافات: `mbstring`, `openssl`, `curl`, `pdo_mysql`, `zip`, `bcmath` أو `gmp`.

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

### 7. توكن GitHub (قراءة فقط)
1. GitHub ← صورتك ← **Settings ← Developer settings ← Personal access tokens ← Fine-grained tokens ← Generate new token**.
2. **Resource owner**: `BexaDevs`. **Repository access**: Only select repositories ← `sim`.
3. **Permissions ← Repository permissions ← Actions: Read-only** (و Metadata: Read-only تُضاف وحدها). لا شيء غيرها.
4. مدة الصلاحية: سنة مثلًا، وضع تذكيرًا لتجديده.
5. أضف التوكن في آخر `.env` على السيرفر:
   ```
   SIMPING_DEPLOY_TOKEN=github_pat_...
   ```
   (لو المستودع غير `BexaDevs/sim` أضف أيضًا `SIMPING_DEPLOY_REPO=owner/repo`.)

### 8. أول تثبيت
أول نسخة تُرفع يدويًا مرة واحدة (zip من File Manager ثم Extract داخل مجلد الصب دومين)، لأنها هي التي تحتوي `simping:pull-deploy`. بعدها كل شيء تلقائي.

## كل نشر بعد ذلك
1. push على `main` ← GitHub Actions يبني النسخة (تبويب Actions، حوالي دقيقتين).
2. خلال دقيقة الكرون ينزّلها ويثبّتها، وبالدقيقة التالية يكمل النشر.
3. للتأكد: افتح `storage/logs/deploy.log`. ستجد `PULLED <commit>` ثم `OK <commit>`.
   - `PULL FAILED`: مشكلة بالتوكن أو بالتنزيل؛ السبب بنفس السطر. الكرون يعيد المحاولة كل دقيقة.
   - `FAILED`: النسخة نُزّلت لكن إكمال النشر فشل؛ الملف `deploy/pending` يبقى والكرون يعيد المحاولة. التفاصيل في `storage/logs/laravel-*.log`.
4. لإعادة تثبيت نفس النسخة: احذف الملف `deploy/current`.

## بعد أول نشر
1. ادخل `https://s.bexaplus.com/login` بحساب الأدمن.
2. **الإعدادات**: سعر الشهر، عنوان محفظة USDT (TRC20)، مفتاح TronGrid، عدد المستقبِلين لكل خط، رابط ملف APK.
3. مفاتيح الإشعارات (VAPID) تُنشأ تلقائيًا مرة واحدة. **لا تعِد إنشاءها** (`simping:vapid --force`) إلا للضرورة: كل المستقبِلين سيضطرون لتفعيل الإشعارات من جديد.

## كيف يثبّت الزبون تطبيق الاستقبال
الرابط: `https://s.bexaplus.com/app`. هو تطبيق ويب (PWA)، ولا يُنزَّل من أي متجر.

**آيفون (iOS 16.4 أو أحدث):**
1. افتح الرابط في **Safari** وسجّل الدخول. الصفحة ستطلب تثبيت التطبيق أولًا.
2. اضغط زر المشاركة، ثم «إضافة إلى الشاشة الرئيسية»، ثم «إضافة».
3. افتح SimPing من أيقونته وسجّل الدخول، ثم اضغط «تفعيل الإشعارات» ووافق.
4. سيصلك إشعار تجريبي. من «الإعدادات» يمكن إرسال إشعار تجريبي آخر.

**أندرويد:** افتح الرابط في Chrome، وسجّل الدخول، واضغط «تفعيل الإشعارات». يمكن أيضًا تثبيت التطبيق من قائمة Chrome، ← «إضافة إلى الشاشة الرئيسية».

**ملاحظات:**
- مفتاح فك التشفير محفوظ على الجهاز فقط. إذا حذف الزبون التطبيق أو مسح بيانات المتصفح، فلن تُقرأ الرسائل القديمة على هذا الجهاز. يكفي أن يفعّل الإشعارات من جديد لتصله الرسائل الجديدة.
- إذا رُفضت الإشعارات: من إعدادات الجهاز ← الإشعارات ← SimPing، يسمح بها ثم يرجع للتطبيق.

## تطبيق المرسِل (أندرويد)
GitHub Actions بيبني التطبيق ويوقّعه (`.github/workflows/android.yml`) كل ما تغيّر شي بمجلد `android/`. وبعدها السيرفر بيسحبه لحاله (`simping:pull-apk`) وبيخدمه على `https://s.bexaplus.com/download/simping.apk`. التطبيقات المثبّتة بتعرض زر التحديث بعد أول نبض.

**مفتاح التوقيع (مرة وحدة، على جهازك):**
1. شغّل هالأمر، واختر كلمة سر قوية:
   `keytool -genkeypair -v -keystore simping-release.jks -keyalg RSA -keysize 4096 -validity 10000 -alias simping`
2. **احتفظ بنسختين احتياطيتين** من الملف `simping-release.jks` ومن كلمة السر، برّا هذا الجهاز. إذا ضاع المفتاح، ما فينا نحدّث التطبيق عند الناس أبداً.
3. حوّل الملف لنص: `[Convert]::ToBase64String([IO.File]::ReadAllBytes("simping-release.jks")) | Set-Clipboard` (PowerShell).
4. GitHub ← المستودع ← Settings ← Secrets and variables ← Actions ← New repository secret. أضف هدول الأربعة:
   - `ANDROID_KEYSTORE_B64`: النص اللي نسخته.
   - `ANDROID_KEYSTORE_PASSWORD`: كلمة سر الملف.
   - `ANDROID_KEY_ALIAS`: `simping`.
   - `ANDROID_KEY_PASSWORD`: كلمة سر المفتاح، وهي نفسها كلمة سر الملف إذا ما اخترت غيرها.
5. لا ترفع ملف `.jks` على GitHub ولا تبعته بأي محادثة. ملفات `.jks` مستثناة أصلاً من git.

**بعد كل بناء:**
- بصفحة الـ Action بيطلع سطر بصمة الشهادة (SHA-256). لازم تبقى نفسها بكل بناء.
- بيطلع بملف `storage/logs/deploy.log` سطر `APK 1.0.<رقم> <sha>`.

**تثبيت الزبون للتطبيق:**
1. على جوال الأندرويد اللي فيه الشريحة، بيفتح صفحة «إضافة جوال» من حسابه ويضغط «تنزيل التطبيق».
2. أندرويد بيطلب يسمح للمتصفح بـ«تثبيت تطبيقات غير معروفة»، فبيوافق.
3. ممكن يطلع تحذير Play Protect لأنو التطبيق بيقرا الرسائل. بيختار «تثبيت على أي حال».
4. بيفتح التطبيق، وبيمسح رمز QR من صفحة «إضافة جوال» على جهاز الاستقبال.
5. بيوافق على تحويل الرسائل لحسابه، وبيسمح بكل البنود بقائمة «تأكد إنه يضل شغّال».

## أمان
- **المفتاح الخاص لمحفظة USDT لا يوضع على السيرفر أبدًا.** السيرفر يقرأ التحويلات الواردة فقط.
- السيرفر لا يرى نص الرسائل: يخزّن نصوصًا مشفّرة فقط، ويحذفها بعد التسليم أو بعد 7 أيام.
- مفتاح توقيع تطبيق أندرويد (APK): الأصل عندك مع نسخ احتياطية. والنسخة اللي على GitHub موجودة كـ Secret مشفّر بس، ومستعملة بالبناء، وبتنحذف من جهاز البناء بعده.
- تطبيق المرسِل:
  - ما بيقبل الربط إلا بسيرفر `s.bexaplus.com`، وعبر HTTPS بس.
  - الرسائل اللي بتنتظر الإرسال مشفّرة بمفتاح ما بيطلع من الجوال.
  - ما في نسخ احتياطي لبياناته.
  - ما في تطبيق تاني بيقدر يدسّله رسائل مزيّفة.
