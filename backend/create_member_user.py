from app.database import SessionLocal
from app.models import User, Member
from app.security import hash_password

db = SessionLocal()

print("🔍 در حال جستجوی عضوی که حساب کاربری ندارد...")

# 1. پیدا کردن یک عضو که User_ID ندارد
member = db.query(Member).filter(Member.User_ID == None).first()

if not member:
    print("❌ همه اعضا دارای حساب کاربری هستند. ابتدا یک عضو جدید در پنل ادمین بسازید.")
else:
    # تولید شماره موبایل و نام کاربری یکتا بر اساس آیدی عضو
    mobile = f"0999{member.Member_ID:06d}"
    username = f"member_{member.Member_ID}"
    
    # بررسی اینکه آیا این شماره موبایل قبلا ثبت شده یا نه
    existing_user = db.query(User).filter(User.MobileNumber == mobile).first()
    if existing_user:
        print(f"⚠️ کاربری با شماره {mobile} از قبل وجود دارد.")
    else:
        # 2. ساخت کاربر شاگرد
        new_user = User(
            FullName=member.FirstName,
            Username=username,
            MobileNumber=mobile,
            Password=hash_password("12345678"), # رمز عبور پیش‌فرض
            Role="member",
            IsActive=True,
            MustChangePassword=False
        )
        db.add(new_user)
        db.flush() # گرفتن User_ID جدید

        # 3. اتصال کاربر به عضو
        member.User_ID = new_user.User_ID
        db.commit()

        print(f"\n✅ کاربر شاگرد با موفقیت ساخته شد و به عضو «{member.FirstName}» متصل شد.")
        print("="*40)
        print(f"👉 شماره موبایل (نام کاربری): {mobile}")
        print(f"👉 رمز عبور: 12345678")
        print("="*40)

db.close()