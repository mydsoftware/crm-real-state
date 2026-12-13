# ۲۴ ملک — CRM حرفه‌ای املاک

CRM تخصصی املاک برای مدیریت فایل‌های ملکی، مالکان، خریداران، مستأجران و سرمایه‌گذاران.

> **توجه:** فایل اصلی `js/app-vanilla.js` به‌خاطر حجم بالا باید از زیپ پروژه جایگزین شود (دستورالعمل پایین).

## ویژگی‌ها

- مدیریت کامل فایل‌های ملکی (فروش، اجاره، رهن، سرمایه‌گذاری)
- مدیریت خواهان‌ها (خریدار، مستأجر، سرمایه‌گذار، تجاری)
- **موتور تطبیق هوشمند** با امتیازدهی وزنی
- ثبت تماس، بازدید، مذاکره و پیگیری
- داشبورد مدیریتی
- جست‌وجو و فیلتر
- پشتیبان‌گیری / بازیابی JSON و خروجی CSV
- رمز عبور ورود
- کاملاً آفلاین (IndexedDB) — بدون سرور خارجی
- PWA قابل نصب روی اندروید و دسکتاپ
- رابط فارسی RTL و Mobile First

## تکمیل فایل اصلی (مهم)

1. فایل `crm-24melk-pwa.zip` را باز کنید.
2. فایل `js/app-vanilla.js` داخل زیپ را کپی کنید.
3. در گیت‌هاب روی مسیر `js/app-vanilla.js` بروید → Edit (مداد) یا Upload files.
4. محتویات را جایگزین و Commit کنید.

یا از طریق ترمینال:

```bash
git clone https://github.com/mydsoftware/crm-real-state.git
cd crm-real-state
# فایل app-vanilla.js کامل را از زیپ کپی کنید روی js/app-vanilla.js
git add js/app-vanilla.js
git commit -m "Add full app-vanilla.js"
git push
```

## اجرا

```bash
git clone https://github.com/mydsoftware/crm-real-state.git
cd crm-real-state
python -m http.server 8080
# سپس http://localhost:8080
```

### نصب PWA

پروژه را روی HTTPS یا localhost سرو کنید، سپس در Chrome → Install app.

## ساختار

```
├── index.html
├── js/app-vanilla.js   # منطق کامل (باید از زیپ جایگزین شود)
├── sw.js
├── manifest.json
├── icons/
└── راهنما.md
```

## تکنولوژی

Vanilla JS + Dexie.js + Tailwind CSS (CDN) + PWA

نسخه ۱.۰ — استفاده شخصی
