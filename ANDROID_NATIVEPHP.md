# DataLingo (notbooklm-exam) — دليل بناء وتشغيل تطبيق أندرويد عبر NativePHP

يوضّح هذا الدليل خطوات تهيئة وبناء وتشغيل تطبيق **DataLingo** على أجهزة ومُحاكيات أندرويد باستخدام **NativePHP for Mobile** (`nativephp/mobile` v4.9+).

---

## 1. الإعدادات والأصول المجهّزة في المشروع
- **اسم التطبيق:** `APP_NAME="DataLingo"`
- **معرّف الحزمة (App ID):** `NATIVEPHP_APP_ID=site.khadimati.datalingo` (في [config/nativephp.php](config/nativephp.php) و`.env.example`)
- **مسار البداية عند فتح التطبيق:** `NATIVEPHP_START_URL=/learn`
- **ألوان أندرويد (هوية NotebookLM):** `NATIVEPHP_ANDROID_COLOR_PRIMARY="#5E4AE3"`
- **أيقونة التطبيق وشاشات البداية:**
  - `public/icon.png` (`1024×1024`، خلفية غير شفافة)
  - `public/splash.png` (`1080×1920` للوضع الفاتح `#F8F9FB`)
  - `public/splash-dark.png` (`1080×1920` للوضع الداكن `#0F172A`)
- **الأصول المبنية والعمل دون اتصال:**
  - يتم تضمين أصول CSS/JS عبر `npm run build` في `public/build/` مع خطوط نظام بديلة في `resources/css/app.css` دون حجب العرض عند انقطاع الإنترنت.
  - يتم حفظ الدفاتر والمصطلحات والأسئلة وقائمة انتظار المزامنة محلياً عبر `IndexedDB` ([public/js/offline-sync.js](public/js/offline-sync.js)) و`Service Worker` ([public/sw.js](public/sw.js)).

---

## 2. المتطلبات الأساسية لبناء أندرويد (Prerequisites)
1. **PHP 8.3+** مع تفعيل إضافات `gd`, `zip`, `dom`, `simplexml`, `curl`, `pdo_sqlite`.
2. **Node.js 20+ & npm** لبناء أصول الواجهة (`npm run build`).
3. **Java Development Kit (JDK 17 أو JDK 21)** مُضاف إلى `PATH` أو محدد في `NATIVEPHP_GRADLE_PATH`.
4. **Android Studio / Android SDK & Platform-Tools (`adb`):**
   - `compile_sdk`: `36` | `min_sdk`: `33` | `target_sdk`: `36` (حسب [config/nativephp.php](config/nativephp.php))
   - اضبط متغيرات البيئة التالية:
     ```powershell
     $env:ANDROID_HOME = "$env:LOCALAPPDATA\Android\Sdk"
     $env:ANDROID_SDK_ROOT = $env:ANDROID_HOME
     $env:Path += ";$env:ANDROID_HOME\platform-tools;$env:ANDROID_HOME\cmdline-tools\latest\bin"
     ```
   - أو في `.env`:
     ```dotenv
     NATIVEPHP_ANDROID_SDK_LOCATION="C:\Users\<USER>\AppData\Local\Android\Sdk"
     NATIVEPHP_GRADLE_PATH="C:\Program Files\Android\Android Studio\jbr"
     ```
5. **على نظام Windows:** تثبيت **7-Zip** في `C:\Program Files\7-Zip\7z.exe` (أو ضبط `NATIVEPHP_7ZIP_LOCATION` في `.env`) لاستخراج حزمة PHP المدمجة لنظام أندرويد.

---

## 3. تهيئة بيئة أندرويد وبناء الحزمة

### الخطوة أ: بناء أصول الواجهة وإكمال تثبيت NativePHP
```powershell
npm ci; if ($LASTEXITCODE -ne 0) { exit $LASTEXITCODE }; npm run build
php artisan native:install android --force
php artisan native:debug
```
> إذا كان Android SDK أو 7-Zip مثبتاً في مسار مخصص، تأكد أن `php artisan native:debug` يعرض `Embedded PHP: Installed` وAndroid Studio / Gradle / Java متوفرة قبل التشغيل.

### الخطوة ب: التحقق من الأجهزة أو تشغيل المحاكي
1. **على هاتف أندرويد فعلي عبر USB:**
   - فعّل **خيارات المطور (Developer Options)** ثم **تصحيح أخطاء USB (USB Debugging)** على الهاتف.
   - وصل الهاتف وتحقق من ظهوره:
     ```powershell
     adb devices
     php artisan native:devices
     ```
2. **أو عبر محاكي أندرويد (AVD):**
   ```powershell
   php artisan native:emulator
   ```

---

## 4. تشغيل التطبيق على الهاتف وبناء APK / AAB

### التشغيل المباشر للتطوير والاختبار على الهاتف أو المحاكي:
```powershell
php artisan native:run android
```
- للتطوير السريع مع إعادة التحميل التلقائي لملفات PHP/Blade:
  ```powershell
  php artisan native:run android --watch
  ```
- لمتابعة سجلات Laravel من داخل جهاز أندرويد مباشرة:
  ```powershell
  php artisan native:tail android --follow
  ```

### بناء حزمة التوزيع الموقّعة (`APK` / `AAB`):
1. توليد بيانات/مفاتيح التوقيع (عند أول بناء release):
   ```powershell
   php artisan native:credentials android
   ```
2. تغليف حزمة التطبيق للإصدار:
   ```powershell
   php artisan native:package android
   ```
3. لتثبيت ملف APK يدوياً عبر `adb`:
   ```powershell
   adb install -r path\to\app-release.apk
   ```
