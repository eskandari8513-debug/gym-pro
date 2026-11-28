from datetime import datetime, timedelta, timezone
import bcrypt
import jwt

from fastapi import Depends, HTTPException
from fastapi.security import HTTPBearer, HTTPAuthorizationCredentials
from sqlalchemy.orm import Session

from app.core.config import JWT_SECRET, JWT_EXPIRE_MINUTES
from app.database import get_db
from app.models import User

bearer = HTTPBearer(auto_error=False)


def verify_password(plain: str, hashed: str) -> bool:
    try:
        normalized = hashed.encode("utf-8")

        # سازگاری با هش‌های PHP
        if normalized.startswith(b"$2y$"):
            normalized = b"$2b$" + normalized[4:]

        return bcrypt.checkpw(plain.encode("utf-8"), normalized)

    except (ValueError, TypeError):
        return False


def hash_password(plain: str) -> str:
    hashed = bcrypt.hashpw(
        plain.encode("utf-8"),
        bcrypt.gensalt()
    )
    return hashed.decode("utf-8")


def create_access_token(user: User) -> str:
    now = datetime.now(timezone.utc)

    payload = {
        "sub": str(user.User_ID),
        "role": user.Role,
        "iat": now,
        "exp": now + timedelta(minutes=JWT_EXPIRE_MINUTES),
    }

    return jwt.encode(payload, JWT_SECRET, algorithm="HS256")


def get_current_user(
    credentials: HTTPAuthorizationCredentials | None = Depends(bearer),
    db: Session = Depends(get_db),
):
    if credentials is None:
        raise HTTPException(
            status_code=401,
            detail="ابتدا وارد حساب کاربری شوید."
        )

    try:
        payload = jwt.decode(
            credentials.credentials,
            JWT_SECRET,
            algorithms=["HS256"]
        )
        user_id = int(payload.get("sub", "0"))

    except (jwt.InvalidTokenError, ValueError, TypeError):
        raise HTTPException(
            status_code=401,
            detail="توکن نامعتبر یا منقضی شده است."
        )

    user = db.query(User).filter(
        User.User_ID == user_id
    ).first()

    if not user or not user.IsActive:
        raise HTTPException(
            status_code=401,
            detail="حساب کاربری فعال نیست."
        )

    return user


def require_roles(*roles):
    def checker(user: User = Depends(get_current_user)):
        if user.Role not in roles:
            raise HTTPException(
                status_code=403,
                detail="شما اجازه دسترسی به این بخش را ندارید."
            )
        return user

    return checker