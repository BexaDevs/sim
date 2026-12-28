# نشر SimPing على Google Play

هذا الدليل لنسخة Google Play من تطبيق المرسِل (الأندرويد). نسخة التنزيل المباشر من `s.bexaplus.com/download/simping.apk` بتضل شغّالة متل ما هي.

## شو جاهز بالتطبيق

| متطلب Google | الحالة |
|---|---|
| استهداف Android 16 (API 36)، مطلوب للتطبيقات الجديدة من 31 آب 2026 | ✅ `targetSdk = 36` |
| دعم صفحات ذاكرة 16 KB، مطلوب من 1 شباط 2027 | ✅ ما في مكتبات أصلية غير متوافقة (التشفير صار Java صافي) |
| ممنوع التطبيق يحدّث حاله من برّا Play | ✅ نسخة `play` ما فيها زر التحديث |
| ممنوع `REQUEST_IGNORE_BATTERY_OPTIMIZATIONS` إلا لحالات محددة | ✅ مش موجودة بنسخة `play`، وبتفتح قائمة إعدادات البطارية بدلها |
| الإفصاح الواضح (Prominent Disclosure) قبل طلب صلاحية الرسائل | ✅ نافذة «كيف يستخدم SimPing رسائلك» قبل طلب الصلاحية |
| رابط سياسة الخصوصية جوا التطبيق وبالمتجر | ✅ https://s.bexaplus.com/privacy |
| طريقة لحذف الحساب | ✅ https://s.bexaplus.com/account/delete، والإعدادات ← حذف الحساب |

GitHub Actions بيبني مع كل تحديث ملف **`simping-play-1.0.<رقم>.aab`** موقّع بمفتاحك. بتلاقيه بصفحة الـ Action تحت **Artifacts** باسم `simping-play-aab`.

---

## 1. حساب المطوّر

1. روح على https://play.google.com/console وسجّل حساب مطوّر (25$ مرة وحدة).
2. **نوع الحساب:**
   - **شركة (Organization):** بدّه رقم D-U-N-S (مجاني من Dun & Bradstreet، بياخد كم يوم). **الأفضل**، لأنه بيقدر ينشر للعموم فوراً.
   - **شخصي (Personal):** الحسابات الشخصية الجديدة لازم تعمل **اختبار مغلق مع 12 مختبِر على الأقل لمدة 14 يوم متواصلة** قبل ما يسمحولها بالنشر للعموم.
3. تأكيد الهوية بالبطاقة الشخصية أو جواز السفر.

## 2. مفتاح التوقيع (قرار مهم، مرة وحدة)

Google Play بتوقّع التطبيق بمفتاحها (Play App Signing). عندك خيارين:

- **أ. تعطي Google نفس مفتاحك الحالي (`simping-release.jks`):** ⭐ **أنصح فيه.**
  الزبون اللي نزّل التطبيق من الرابط المباشر بيقدر ينتقل لنسخة Play بدون ما يحذف التطبيق، والعكس كمان.
  بالصفحة **Create app ← App signing ← Use a different key ← Export and upload a key from Java keystore**، وبتتبع خطواتهم بأداة PEPK على جهازك مع ملف `.jks` وكلمة السر. لا تبعتلي الملف ولا كلمة السر.
- **ب. تخلّي Google تعمل مفتاح جديد:**
  أسهل، بس النسختين بيصيروا غير متوافقين: اللي بدّه يغيّر من نسخة لنسخة لازم يحذف التطبيق أول.

بكل الحالتين، الملف اللي بيبنيه GitHub موقّع بمفتاحك، وهاد بيصير «مفتاح الرفع» (upload key).

## 3. إنشاء التطبيق

**Create app:**
- App name: `SimPing`
- Default language: العربية (ar)، وضيف الإنجليزية ترجمة.
- App or game: App
- Free or paid: **Free** (ما في أي دفع بالتطبيق ولا بالموقع، والتفعيل من الإدارة).

## 4. صفحة المتجر (Store listing)

**الاسم:** SimPing — تحويل رسائل SIM

**الوصف القصير (80 حرف):**
- ع: `حوّل رسائل SMS من شريحة بجوال أندرويد إلى آيفونك أو أي جهاز، مشفّرة بالكامل.`
- En: `Forward SMS from a SIM in an Android phone to your iPhone or any device, encrypted.`

**الوصف الكامل (عربي):**
```
SimPing بيخليك تستقبل رسائل SMS لشريحة موجودة بجوال أندرويد تاني، على الآيفون أو أي جهاز تاني.

مناسب إذا:
• شريحتك بجوال تاني (مثلاً جوال مخصّص أو مسكّر).
• بدك أكواد التحقق والرسائل البنكية توصلك وين ما كنت.

كيف بيشتغل:
1. ثبّت SimPing على جوال الأندرويد اللي فيه الشريحة.
2. افتح s.bexaplus.com على جهازك التاني واعمل حساب.
3. امسح رمز الربط، وخلص: كل رسالة بتوصل على الشريحة بتوصلك إشعار فوراً.

الوظيفة الأساسية للتطبيق هي مزامنة رسائل SMS بين أجهزتك، ولهيك بيطلب صلاحية استقبال الرسائل.

الخصوصية أولاً:
• كل رسالة بتتشفّر على جوال الأندرويد قبل ما تطلع منه (تشفير من طرف لطرف). سيرفرنا ما بيقدر يقرأها.
• الرسائل بتنمسح من السيرفر بعد ما توصل أو بعد 7 أيام.
• ما في إعلانات وما منبيع بيانات.

يدعم الجوالات بشريحتين، وبيبيّن الكود بعنوان الإشعار ليسهل نسخه.
```

**الوصف الكامل (English):**
```
SimPing lets you receive the SMS of a SIM that sits in another Android phone, on your iPhone or any other device.

Useful when:
• Your SIM is in a different phone (a dedicated or locked phone).
• You need verification codes and bank messages wherever you are.

How it works:
1. Install SimPing on the Android phone that holds the SIM.
2. Open s.bexaplus.com on your other device and create an account.
3. Scan the link code. Every SMS that reaches the SIM arrives as a notification right away.

The app's core function is syncing SMS across your own devices, which is why it needs the SMS receive permission.

Privacy first:
• Every message is encrypted on the Android phone before it leaves (end-to-end). Our server cannot read it.
• Messages are deleted from the server once delivered, or after 7 days.
• No ads, no data selling.

Supports dual-SIM phones and puts codes in the notification title for quick copying.
```

**الصور المطلوبة:**
- أيقونة 512×512: `public/icons/icon-512.png`.
- صورة عرض 1024×500: بعملها إذا بدك.
- لقطتين شاشة على الأقل من الجوال: شاشة الربط، وشاشة الحالة، ورسالة واصلة على الآيفون.

**التصنيف:** Communication · **الإيميل:** إيميل الدعم تبعك · **الموقع:** https://s.bexaplus.com

## 5. محتوى التطبيق (App content)

**سياسة الخصوصية:** `https://s.bexaplus.com/privacy`

**الوصول للتطبيق (App access):** «All or some functionality is restricted».
المراجِع بيحتاج حساب تجريبي لحتى يربط التطبيق. اعمل حساب زبون تجريبي، وفعّل خطه من لوحة الإدارة، وحط التعليمات هيك:
```
1. On any computer or phone, open https://s.bexaplus.com and sign in with the demo account below.
2. Open "Add phone" to see a link QR code and an 8-character code.
3. In the SimPing app, tap "Scan QR code" (or type the code), agree to the disclosure and allow the permissions.
4. Send an SMS to the phone: it appears on the web page within seconds.
Email: <demo account email>
Password: <demo account password>
```
(اكتب الإيميل وكلمة السر بنفسك بالكونسول. لا تبعتلي ياهم.)

**الإعلانات:** No ads.

**تقييم المحتوى:** عبّي الاستبيان: Category = Utility/Communication، وما في عنف ولا محتوى للبالغين ولا مقامرة. بيطلع للجميع.

**الجمهور المستهدف:** 18+ فقط.

**أمان البيانات (Data safety):**

| السؤال | الجواب |
|---|---|
| Does your app collect or share user data? | Yes |
| Is all data encrypted in transit? | Yes |
| Can users request deletion? | Yes, `https://s.bexaplus.com/account/delete` |

البيانات اللي بتنجمع (كلها **Collected**، **Not shared**، **Required**، والغرض **App functionality**):
- **Messages → SMS or MMS.** ملاحظة: الرسائل مشفّرة من طرف لطرف، يعني فينا نختار إنها مش «مجموعة» لأن المطوّر ما بيقدر يقراها. بس الأسلم نعلنها.
- **Personal info → Email address, Name** (الحساب، و**Account management** كغرض إضافي).
- **Device or other IDs** (معرّف جهاز الإرسال عندنا).
- **App info and performance → Diagnostics** (البطارية والشبكة والصلاحيات لإظهار حالة الجوال).

**إعلان الصلاحيات (Permissions declaration):** بيطلع لما ترفع أول ملف.
- **Core functionality:** `SMS based ... ` ← اختار **Cross-device synchronization or transfer of SMS or calls**.
- **الصلاحيات:** `RECEIVE_SMS`.
- **الوصف (انسخه):**
```
SimPing's core and only function is forwarding SMS received on the SIM cards of this Android phone to the user's own other devices (iPhone, Android or computer) that they link with a QR code. The app uses RECEIVE_SMS to get each incoming message as it arrives, encrypts it end-to-end on the phone with the public key of the user's receiving device, and uploads only the ciphertext. Our server cannot read messages and deletes them after delivery or 7 days. There is no alternative API that delivers incoming SMS to a non-default app. A prominent disclosure is shown before the permission is requested, and the user can unlink at any time.
```
- **فيديو قصير** (بيطلبوه عادة، 30–60 ثانية، ارفعه على YouTube كـ Unlisted):
  1. فتح التطبيق، ثم مسح رمز QR من صفحة «إضافة جوال».
  2. ظهور نافذة الإفصاح، ثم «موافق»، ثم السماح بالصلاحيات.
  3. إرسال SMS للجوال، ووصولها على جهاز الاستقبال.

**خدمة تعمل بالخلفية (Foreground service):** بيطلبوها لأن التطبيق بيستعمل `specialUse`.
```
SimPing keeps a foreground service with an ongoing notification while the phone is linked, so incoming SMS are forwarded immediately even when the app is closed, and the notification tells the user which account their SMS are forwarded to. It is a user-initiated, user-visible relay; stopping it (unlinking) stops forwarding. No other foreground service type fits SMS relay.
```
استعمل نفس الفيديو.

## 6. الرفع والنشر

1. GitHub ← **Actions** ← آخر تشغيل لـ **Android** ← **Artifacts** ← نزّل `simping-play-aab` وفك الضغط.
2. Play Console ← **Testing ← Internal testing** ← Create release ← ارفع ملف `.aab` ← Save ← Review ← Rollout.
3. جرّب من رابط الاختبار الداخلي على جوال الأندرويد.
4. **حساب شخصي:** Closed testing مع 12 مختبِر لمدة 14 يوم. **حساب شركة:** روح مباشرة على **Production**.
5. المراجعة الأولى بتاخد من كم يوم لأسبوعين، لأنه في صلاحية رسائل.

**كل تحديث بعد هيك:** رقم النسخة بيزيد لحاله مع كل بناء من GitHub. نزّل الـ `.aab` الجديد وارفعه كـ release جديد.

## إذا Google رفضت

- **رسالتهم بتقول «Permission not core functionality»:** بتعمل appeal، وبتوضّح إنه التطبيق ما بيعمل أي شي غير التحويل. الوصف فوق مكتوب لهالغرض.
- **بكل الأحوال:** نسخة التنزيل المباشر بتضل شغّالة للزبائن، مع الشرح المصوّر بصفحة «إضافة جوال».
