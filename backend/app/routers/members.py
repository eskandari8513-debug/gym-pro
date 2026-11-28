from datetime import date
from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from sqlalchemy import or_
from sqlalchemy.exc import IntegrityError
from app.database import get_db
from app.models import User, Member
from app.schemas import MemberCreate, MemberUpdate
from app.security import require_roles, hash_password

router = APIRouter(prefix="/api/members", tags=["مدیریت اعضا"])

def member_to_dict(member):
    return {
        "member_id": member.Member_ID,
        "first_name": member.FirstName,
        "national_id": member.National_ID,
        "phone_number": member.PhoneNumber,
        "gender": member.Gender,
        "date_of_birth": member.DateOfBirth,
        "registration_date": member.RegistrationDate,
        "start_date": member.StartDate,
        "end_date": member.EndDate,
        "trainer_id": member.Trainer_ID,  # 👈 اضافه شد
    }

def validate_dates(data):
    start = data.get("start_date")
    end = data.get("end_date")
    if start and end and start > end:
        raise HTTPException(status_code=400, detail="تاریخ پایان عضویت نمی‌تواند قبل از تاریخ شروع باشد.")

@router.get("/")
def get_members(
    search: str = Query(default="", max_length=100),
    skip: int = Query(default=0, ge=0),
    limit: int = Query(default=50, ge=1, le=100),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    query = db.query(Member)
    if search.strip():
        term = f"%{search.strip()}%"
        query = query.filter(or_(Member.FirstName.ilike(term), Member.National_ID.ilike(term), Member.PhoneNumber.ilike(term)))
    total = query.count()
    members = query.order_by(Member.Member_ID.desc()).offset(skip).limit(limit).all()
    return {"total": total, "members": [member_to_dict(m) for m in members]}

@router.get("/{member_id}")
def get_member(
    member_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    member = db.query(Member).filter(Member.Member_ID == member_id).first()
    if not member:
        raise HTTPException(status_code=404, detail="عضو موردنظر پیدا نشد.")
    return member_to_dict(member)

@router.post("/", status_code=201)
def create_member(
    data: MemberCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    values = data.model_dump()
    create_login = values.pop("create_login", False)
    username = values.pop("username", None)
    password = values.pop("password", None)
    
    values["first_name"] = values["first_name"].strip()
    for field in ("national_id", "phone_number", "gender"):
        if values[field] is not None:
            values[field] = values[field].strip() or None
    if not values["registration_date"]:
        values["registration_date"] = date.today()
    validate_dates(values)

    try:
        member = Member(
            FirstName=values["first_name"],
            National_ID=values["national_id"],
            PhoneNumber=values["phone_number"],
            Gender=values["gender"],
            DateOfBirth=values["date_of_birth"],
            RegistrationDate=values["registration_date"],
            StartDate=values["start_date"],
            EndDate=values["end_date"],
            Trainer_ID=values.get("trainer_id"),  # 👈 اضافه شد
        )
        db.add(member)
        db.flush()

        if create_login:
            if not username or not password:
                raise HTTPException(status_code=400, detail="نام کاربری و رمز عبور الزامی است.")
            if not values["phone_number"]:
                raise HTTPException(status_code=400, detail="برای ساخت حساب کاربری، شماره تماس الزامی است.")
            existing_user = db.query(User).filter(User.MobileNumber == values["phone_number"]).first()
            if existing_user:
                raise HTTPException(status_code=400, detail="این شماره موبایل قبلاً برای کاربر دیگری ثبت شده است.")

            new_user = User(
                FullName=values["first_name"],
                Username=username,
                MobileNumber=values["phone_number"],
                Password=hash_password(password),
                Role="member",
                IsActive=True,
                MustChangePassword=False
            )
            db.add(new_user)
            db.flush()
            member.User_ID = new_user.User_ID

        db.commit()
        db.refresh(member)

    except IntegrityError:
        db.rollback()
        raise HTTPException(status_code=409, detail="کد ملی یا نام کاربری واردشده قبلاً ثبت شده است.")
    except HTTPException as he:
        db.rollback()
        raise he
    except Exception as e:
        db.rollback()
        raise HTTPException(status_code=500, detail=f"خطای داخلی: {str(e)}")

    return {"message": "عضو با موفقیت ثبت شد.", "member": member_to_dict(member)}

@router.put("/{member_id}")
def update_member(
    member_id: int,
    data: MemberUpdate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    member = db.query(Member).filter(Member.Member_ID == member_id).first()
    if not member:
        raise HTTPException(status_code=404, detail="عضو موردنظر پیدا نشد.")

    values = data.model_dump(exclude_unset=True)
    if "first_name" in values:
        if values["first_name"] is None or not values["first_name"].strip():
            raise HTTPException(status_code=400, detail="نام عضو نمی‌تواند خالی باشد.")
        values["first_name"] = values["first_name"].strip()
    for field in ("national_id", "phone_number", "gender"):
        if field in values and values[field] is not None:
            values[field] = values[field].strip() or None

    current_values = {"start_date": member.StartDate, "end_date": member.EndDate}
    validate_dates({**current_values, **values})

    column_map = {
        "first_name": "FirstName",
        "national_id": "National_ID",
        "phone_number": "PhoneNumber",
        "gender": "Gender",
        "date_of_birth": "DateOfBirth",
        "registration_date": "RegistrationDate",
        "start_date": "StartDate",
        "end_date": "EndDate",
        "trainer_id": "Trainer_ID",  # 👈 اضافه شد
    }

    try:
        for key, value in values.items():
            setattr(member, column_map[key], value)
        db.commit()
        db.refresh(member)
    except IntegrityError:
        db.rollback()
        raise HTTPException(status_code=409, detail="کد ملی واردشده قبلاً ثبت شده است.")

    return {"message": "اطلاعات عضو با موفقیت ویرایش شد.", "member": member_to_dict(member)}