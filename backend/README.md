# Backend - Gym Pro

## راه‌اندازی در Windows با XAMPP

1. مطمئن شو MySQL در XAMPP روشن است و دیتابیس `gymmanagement` وجود دارد.
2. در این پوشه ترمینال باز کن:
   ```powershell
   py -m venv .venv
   .venv\Scripts\activate
   pip install -r requirements.txt
   copy .env.example .env
   ```
3. فایل `.env` را باز کن و اطلاعات اتصال MySQL را تنظیم کن. مقدار `JWT_SECRET` را با یک رشته تصادفی طولانی عوض کن.
4. اجرا:
   ```powershell
   uvicorn app.main:app --reload
   ```
5. مستندات API:
   `http://127.0.0.1:8000/docs`

این نسخه فقط نقطه شروع مهاجرت است: ورود، اطلاعات کاربر جاری و یک مسیر نمونه مدیر را پیاده می‌کند. جدول‌ها یا داده‌های موجود را ایجاد، حذف یا تغییر نمی‌دهد.
