from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from pydantic import BaseModel
from typing import Optional
from app.database import get_db
from app.models import User, Trainer, Member
from app.security import require_roles, hash_password

router = APIRouter(prefix="/api/trainers", tags=["مدیریت مربیان"])

class TrainerCreate(BaseModel):
    trainer_name: str
    phone_number: Optional[str] = None
    specialty: Optional[str] = None
    salary: Optional[float] = None
    trainer_type: Optional[str] = None
    create_login: bool = False
    password: Optional[str] = None

@router.get("/")
def get_trainers(db: Session = Depends(get_db), admin: User = Depends(require_roles("admin"))):
    trainers = db.query(Trainer).all()
    result = []
    for t in trainers:
        result.append({
            "trainer_id": t.Trainer_ID,
            "trainer_name": t.TrainerName,
            "phone_number": t.PhoneNumber,
            "specialty": t.Specialty,
            "salary": float(t.Salary) if t.Salary else None,
            "trainer_type": t.TrainerType
        })
    return {"trainers": result}

@router.post("/")
def create_trainer(
    data: TrainerCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    new_trainer = Trainer(
        TrainerName=data.trainer_name,
        PhoneNumber=data.phone_number,
        Specialty=data.specialty,
        Salary=data.salary,
        TrainerType=data.trainer_type
    )
    db.add(new_trainer)
    db.flush()

    if data.create_login:
        if not data.phone_number or not data.password:
            raise HTTPException(status_code=400, detail="برای ساخت حساب کاربری، شماره تماس و رمز عبور الزامی است.")
        
        existing = db.query(User).filter(User.MobileNumber == data.phone_number).first()
        if existing:
            raise HTTPException(status_code=400, detail="این شماره موبایل قبلاً ثبت شده است.")

        new_user = User(
            FullName=data.trainer_name,
            Username=data.phone_number,
            MobileNumber=data.phone_number,
            Password=hash_password(data.password),
            Role="trainer",
            IsActive=True,
            MustChangePassword=False
        )
        db.add(new_user)
        db.flush()
        
        new_trainer.User_ID = new_user.User_ID

    db.commit()
    return {"message": "مربی با موفقیت ثبت شد", "trainer_id": new_trainer.Trainer_ID}

@router.get("/{trainer_id}/members")
def get_trainer_members(
    trainer_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer"))
):
    members = db.query(Member).filter(Member.Trainer_ID == trainer_id).all()
    return {"members": members}