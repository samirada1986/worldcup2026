# سایت بهار افلاطونیان (نسخهٔ استاتیک برای Netlify)

این نسخه کاملاً استاتیک است: **بدون PHP، بدون دیتابیس و بدون پنل مدیریت.** همهٔ محتوا داخل همین پوشه است.

## فایل‌ها

| فایل / پوشه | کار |
|---|---|
| `index.html` | خود سایت: صفحه‌ها، طراحی، منطق |
| `config.js` | حالت استاتیک (`BAHAR_STATIC = true`) و محل داده‌ها (`./data`) |
| `data/bootstrap.json` | **همهٔ محتوای سایت:** نام، بیوگرافی، مجموعه‌ها، عکس‌ها و کپشن‌ها، اسلایدشو، نوشته‌ها، تحصیلات، تماس |
| `data/articles/<id>.json` | متن کامل هر نوشته، مثلاً `1.json` = آرتیست استیتمنت |
| `images/` | عکس‌ها (۲۴۰۰ پیکسل) و Thumbnailها (۴۸۰ پیکسل)، به‌اضافهٔ پرتره |
| `netlify.toml` | تنظیمات Netlify (بدون Build) |
| `vendor/`، `fonts/`، `support.js` | React، فونت‌ها و اجراگر. تغییرشان ندهید. |

## آپلود روی هاست معمولی (مثلاً میهن وب هاست)

1. وارد cPanel یا DirectAdmin هاست شوید ← **File Manager** ← پوشهٔ `public_html` (در DirectAdmin: `domains/دامنه/public_html`).
2. فایل‌های پیش‌فرض هاست مثل `index.html` یا `default.html` را پاک کنید.
3. فایل `bahar-site-upload.zip` را همان‌جا آپلود کنید ← راست‌کلیک ← **Extract**. `index.html` باید مستقیم داخل `public_html` باشد.
4. فایل zip را پاک کنید. در تنظیمات File Manager گزینهٔ **Show Hidden Files** را بزنید و مطمئن شوید `.htaccess` هست.
5. **SSL** را فعال کنید: cPanel ← *SSL/TLS Status* ← *Run AutoSSL*، یا در DirectAdmin ← *SSL Certificates* ← *Let's Encrypt*.

**فرم تماس روی هاست معمولی:** به‌طور پیش‌فرض (`BAHAR_FORM = 'mailto'` در `config.js`) برنامهٔ ایمیل بازدیدکننده را با متن آماده باز می‌کند. اگر می‌خواهید پیام‌ها بدون باز شدن برنامهٔ ایمیل برسند:
1. در formspree.io یک فرم رایگان بسازید.
2. آدرسش را در `config.js` بگذارید: `window.BAHAR_FORM = 'https://formspree.io/f/xxxx';`

## تنظیمات Netlify (فقط اگر روی Netlify است)

1. **Base directory:** `bahar-site`
2. **فرم تماس:** در `config.js` بنویسید `window.BAHAR_FORM = 'netlify';`، بعد Netlify ← سایت ← **Forms** ← **Enable form detection** ← یک بار **Trigger deploy**.
3. **دریافت پیام‌ها با ایمیل:** **Forms** ← **Form notifications** ← **Add notification** ← **Email notification** ← فرم `contact`.

پیام‌ها در صفحهٔ Forms در Netlify هم دیده می‌شوند. سقف رایگان Netlify Forms حدود ۱۰۰ پیام در ماه است.

## تغییر محتوا (بدون پنل مدیریت)

همهٔ متن‌ها در `data/bootstrap.json` هستند. هر متن دو زبان دارد: `{"en": "...", "fa": "..."}`. فایل را در GitHub ویرایش و Commit کنید. Netlify خودش دوباره منتشر می‌کند.

- **بیوگرافی:** `bio.headline` و `bio.body`
- **متن مجموعه:** `series[0].title` و `blurb` و `statement`
- **کپشن عکس‌ها:** `series[0].photos[n].caption` و `place` (محل و تاریخ)
- **ایمیل تماس:** `contact.blocks[0].body`
- **اینستاگرام:** `site.instagram` (مثلاً `"@name"`) و `site.instagram_url` (`"https://www.instagram.com/name/"`)
- **اسلایدشو:** فهرست `home`. هر مورد به یک عکس از `series` اشاره می‌کند (`photo.index` از ۰ شروع می‌شود).
- **رویداد پیش‌رو:** در `news.upcoming` بنویسید: `{"label": {...}, "title": {...}, "body": {...}, "until": "2026-12-31"}`. بعد از تاریخ `until` خودکار پنهان می‌شود.
- **عکس جدید:**
  1. فایل را در `images/` بگذارید. JPEG با sRGB، عرض حداکثر ۲۴۰۰ پیکسل.
  2. یک Thumbnail با عرض ۴۸۰ پیکسل هم کنارش بگذارید.
  3. یک مورد به `series[...].photos` اضافه کنید، با `image_url`، `thumb_url`، `plate` و `plate_no`.

**قبل از Commit:** JSON نباید خطا داشته باشد (کاما و گیومه). اگر خراب شود، سایت پیام «سایت بارگذاری نشد» نشان می‌دهد. برای بررسی می‌توانید از jsonlint.com استفاده کنید.

## اگر روزی بک‌اند PHP اضافه شد

در `config.js`:
- `BAHAR_STATIC = false`
- `BAHAR_API_BASE` = آدرس API بک‌اند

پنل مدیریت و فرم تماس بک‌اند دوباره فعال می‌شوند.
