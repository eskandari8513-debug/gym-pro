from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session

from app.database import get_db
from app.models import User, Member, Trainer
from app.schemas import (
    LoginRequest,
    LoginResponse,
    UserResponse,
    ChangePasswordRequest,
)
from app.security import (
    verify_password,
    hash_password,
    create_access_token,
    get_current_user,
)

router = APIRouter(prefix="/api/auth", tags=["احراز هویت"])


def serialize_user(user: User, db: Session = None):
    member_id = None
    trainer_id = None
    
    if db:
        if user.Role == "member":
            member = db.query(Member).filter(Member.User_ID == user.User_ID).first()
            if member:
                member_id = member.Member_ID
        elif user.Role == "trainer":
            trainer = db.query(Trainer).filter(Trainer.User_ID == user.User_ID).first()
            if trainer:
                trainer_id = trainer.Trainer_ID

    return UserResponse(
        user_id=user.User_ID,
        full_name=user.FullName,
        mobile=user.MobileNumber,
        role=user.Role,
        must_change_password=bool(user.MustChangePassword),
        member_id=member_id,
        trainer_id=trainer_id
    )


@router.post("/login", response_model=LoginResponse)
def login(data: LoginRequest, db: Session = Depends(get_db)):
    mobile = data.mobile.strip()
    user = db.query(User).filter(User.MobileNumber == mobile).first()

    if not user or not user.IsActive or not verify_password(data.password, user.Password):
        raise HTTPException(status_code=401, detail="شماره موبایل یا رمز عبور اشتباه است.")

    return LoginResponse(
        access_token=create_access_token(user),
        user=serialize_user(user, db)
    )


@router.get("/me", response_model=UserResponse)
def me(user: User = Depends(get_current_user), db: Session = Depends(get_db)):
    return serialize_user(user, db)


@router.post("/change-password")
def change_password(
    data: ChangePasswordRequest,
    user: User = Depends(get_current_user),
    db: Session = Depends(get_db),
):
    if not verify_password(data.current_password, user.Password):
        raise HTTPException(status_code=400, detail="رمز عبور فعلی اشتباه است.")

    if data.current_password == data.new_password:
        raise HTTPException(status_code=400, detail="رمز جدید باید با رمز فعلی متفاوت باشد.")
    
    if len(data.new_password.encode("utf-8")) > 72:
         raise HTTPException(status_code=400, detail="رمز جدید بیش از حد طولانی است.")

    user.Password = hash_password(data.new_password)
    user.MustChangePassword = False
    db.commit()
    db.refresh(user)

    return {
        "message": "رمز عبور با موفقیت تغییر کرد.",
        "user": serialize_user(user, db)
    }