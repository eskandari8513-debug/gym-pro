from pydantic import BaseModel, Field
from datetime import date
from decimal import Decimal
from typing import Optional

# -------------------------
# احراز هویت
# -------------------------
class LoginRequest(BaseModel):
    mobile: str
    password: str

class ChangePasswordRequest(BaseModel):
    current_password: str
    new_password: str = Field(min_length=8, max_length=72)

class UserResponse(BaseModel):
    user_id: int
    full_name: str
    mobile: str | None
    role: str
    must_change_password: bool
    member_id: Optional[int] = None
    trainer_id: Optional[int] = None

class LoginResponse(BaseModel):
    access_token: str
    token_type: str = "bearer"
    user: UserResponse

# -------------------------
# اعضا
# -------------------------
class MemberCreate(BaseModel):
    first_name: str = Field(min_length=1, max_length=100)
    national_id: Optional[str] = Field(default=None, max_length=20)
    phone_number: Optional[str] = Field(default=None, max_length=20)
    gender: Optional[str] = Field(default=None, max_length=10)
    date_of_birth: Optional[date] = None
    registration_date: Optional[date] = None
    start_date: Optional[date] = None
    end_date: Optional[date] = None
    trainer_id: Optional[int] = None  # 👈 اضافه شد

    create_login: bool = False
    username: Optional[str] = Field(default=None, max_length=50)
    password: Optional[str] = Field(default=None, min_length=8, max_length=72)

class MemberUpdate(BaseModel):
    first_name: Optional[str] = Field(default=None, min_length=1, max_length=100)
    national_id: Optional[str] = Field(default=None, max_length=20)
    phone_number: Optional[str] = Field(default=None, max_length=20)
    gender: Optional[str] = Field(default=None, max_length=10)
    date_of_birth: Optional[date] = None
    registration_date: Optional[date] = None
    start_date: Optional[date] = None
    end_date: Optional[date] = None
    trainer_id: Optional[int] = None  # 👈 اضافه شد

class MemberResponse(BaseModel):
    member_id: int
    first_name: str
    national_id: Optional[str]
    phone_number: Optional[str]
    gender: Optional[str]
    date_of_birth: Optional[date]
    registration_date: Optional[date]
    start_date: Optional[date]
    end_date: Optional[date]

# -------------------------
# پلن‌های عضویت
# -------------------------
class MembershipPlanCreate(BaseModel):
    plan_name: str = Field(min_length=1, max_length=100)
    membership_type: str = Field(default="normal", max_length=20)
    duration_days: int = Field(gt=0, le=3650)
    price: Decimal = Field(ge=0, max_digits=10, decimal_places=2)
    description: Optional[str] = None

class MembershipPlanUpdate(BaseModel):
    plan_name: Optional[str] = Field(default=None, min_length=1, max_length=100)
    membership_type: Optional[str] = Field(default=None, max_length=20)
    duration_days: Optional[int] = Field(default=None, gt=0, le=3650)
    price: Optional[Decimal] = Field(default=None, ge=0, max_digits=10, decimal_places=2)
    description: Optional[str] = None
    is_active: Optional[bool] = None

# -------------------------
# اشتراک اعضا
# -------------------------
class SubscriptionCreate(BaseModel):
    member_id: int = Field(gt=0)
    plan_id: int = Field(gt=0)
    start_date: date
    price: Optional[Decimal] = Field(default=None, ge=0, max_digits=10, decimal_places=2)
    initial_payment_amount: Optional[Decimal] = Field(default=None, ge=0, max_digits=10, decimal_places=2)
    initial_payment_method: str = Field(default="cash", max_length=50)
    initial_payment_date: Optional[date] = None
    initial_payment_description: Optional[str] = Field(default=None, max_length=255)

class SubscriptionCancel(BaseModel):
    reason: str = Field(min_length=3, max_length=1000)

# -------------------------
# پرداخت‌های باشگاه
# -------------------------
class PaymentCreate(BaseModel):
    subscription_id: int = Field(gt=0)
    amount: Decimal = Field(gt=0, max_digits=10, decimal_places=2)
    payment_method: str = Field(default="cash", min_length=1, max_length=50)
    payment_date: Optional[date] = None
    description: Optional[str] = Field(default=None, max_length=255)

class PaymentResponse(BaseModel):
    payment_id: int
    amount: Decimal
    payment_date: Optional[date]
    member_id: Optional[int]
    payment_method: Optional[str]
    payment_type: Optional[str]
    subscription_id: Optional[int]
    description: Optional[str]

# -------------------------
# وضعیت مالی اشتراک
# -------------------------
class SubscriptionBalanceResponse(BaseModel):
    subscription_id: int
    member_id: int
    total_price: Decimal
    total_paid: Decimal
    remaining_debt: Decimal
    payment_status: str