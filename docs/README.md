# نظام إدارة العيادة (Clinic Management System)

## التشغيل المحلي (XAMPP / Windows)

1. تأكد من تشغيل **MySQL / MariaDB** من لوحة تحكم XAMPP (مضبوط حالياً على المنفذ `3307` في `.env`).
2. لتنفيذ الترحيلات والبيانات التجريبية:
   ```powershell
   cd /D "D:\sapphire\The Projacte\clinec"
   D:\xampp\php\php.exe artisan migrate --seed
   ```
3. لتشغيل خادم الويب وخادم الإشعارات اللحظي معاً:
   - شغّل الملف `start-clinic.bat` أو افتح نافذتي طرفية:
   ```powershell
   D:\xampp\php\php.exe artisan clinic:ws-serve
   D:\xampp\php\php.exe artisan serve --host=127.0.0.1 --port=8000
   ```
4. للنسخ الاحتياطي (قاعدة البيانات + الملفات الطبية):
   ```powershell
   D:\xampp\php\php.exe artisan clinic:backup
   ```
5. لتشغيل الاختبارات:
   ```powershell
   D:\xampp\php\php.exe vendor\bin\phpunit
   ```

## الحسابات التجريبية (كلمة المرور: `Clinic@123`)
- مدير النظام: `admin@clinic.local`
- دكتور باطنة وقلب: `karim@clinic.local`
- دكتور أطفال: `mona@clinic.local`
- التمريض: `nurse1@clinic.local` / `nurse2@clinic.local`
- الاستقبال: `reception@clinic.local`
