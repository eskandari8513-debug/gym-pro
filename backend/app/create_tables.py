from app.database import engine, Base
# ایمپورت کردن همه مدل‌ها برای اینکه SQLAlchemy آن‌ها را بشناسد
from app import models

def create_tables():
    print("در حال ساخت جداول در دیتابیس...")
    Base.metadata.create_all(bind=engine)
    print("✅ همه جداول با موفقیت ساخته شدند.")

if __name__ == "__main__":
    create_tables()