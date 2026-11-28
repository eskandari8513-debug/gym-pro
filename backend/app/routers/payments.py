from datetime import date
from decimal import Decimal

from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from sqlalchemy import func

from app.database import get_db
from app.models import User, Member, MemberSubscription, Payment
from app.schemas import PaymentCreate
from app.security import require_roles


router = APIRouter(
    prefix="/api/payments",
    tags=["مدیریت پرداخت‌ها"]
)


# -------------------------
# محاسبه وضعیت مالی اشتراک
# -------------------------

def calculate_balance(db: Session, subscription: MemberSubscription):
    total_price = Decimal(str(subscription.Price or 0))

    total_paid = db.query(
        func.coalesce(func.sum(Payment.Amount), 0)
    ).filter(
        Payment.Subscription_ID == subscription.Subscription_ID,
        Payment.PaymentType == "subscription"
    ).scalar()

    total_paid = Decimal(str(total_paid or 0))

    remaining_debt = max(
        total_price - total_paid,
        Decimal("0.00")
    )

    if total_paid == 0:
        payment_status = "unpaid"
    elif total_paid < total_price:
        # باید با مقدار مورد انتظار فرانت‌اند و subscriptions.py یکسان باشد.
        payment_status = "partial"
    elif total_paid == total_price:
        payment_status = "paid"
    else:
        payment_status = "overpaid"

    return {
        "subscription_id": subscription.Subscription_ID,
        "member_id": subscription.Member_ID,
        "total_price": total_price,
        "total_paid": total_paid,
        "remaining_debt": remaining_debt,
        "payment_status": payment_status
    }


# -------------------------
# ثبت پرداخت جدید
# -------------------------

@router.post("/")
def create_payment(
    data: PaymentCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    subscription = db.query(MemberSubscription).filter(
        MemberSubscription.Subscription_ID == data.subscription_id
    ).first()

    if not subscription:
        raise HTTPException(
            status_code=404,
            detail="اشتراک موردنظر پیدا نشد."
        )

    if data.amount <= 0:
        raise HTTPException(
            status_code=400,
            detail="مبلغ پرداخت باید بیشتر از صفر باشد."
        )

    balance = calculate_balance(db, subscription)

    if data.amount > balance["remaining_debt"]:
        raise HTTPException(
            status_code=400,
            detail=(
                f"مبلغ پرداخت بیشتر از بدهی باقی‌مانده است. "
                f"مانده بدهی: {balance['remaining_debt']} تومان"
            )
        )

    payment = Payment(
        Amount=data.amount,
        PaymentDate=data.payment_date or date.today(),
        Member_ID=subscription.Member_ID,
        PaymentMethod=data.payment_method,
        PaymentType="subscription",
        Subscription_ID=subscription.Subscription_ID,
        ServicePurchase_ID=None,
        Description=data.description
    )

    try:
        db.add(payment)
        db.commit()
        db.refresh(payment)

    except Exception:
        db.rollback()
        raise HTTPException(
            status_code=500,
            detail="ثبت پرداخت انجام نشد."
        )

    updated_balance = calculate_balance(db, subscription)

    return {
        "message": "پرداخت با موفقیت ثبت شد.",
        "payment": {
            "payment_id": payment.Payment_ID,
            "amount": payment.Amount,
            "payment_date": payment.PaymentDate,
            "member_id": payment.Member_ID,
            "payment_method": payment.PaymentMethod,
            "payment_type": payment.PaymentType,
            "subscription_id": payment.Subscription_ID,
            "description": payment.Description
        },
        "balance": updated_balance
    }


# -------------------------
# فهرست پرداخت‌ها
# -------------------------

@router.get("/")
def get_payments(
    member_id: int | None = Query(default=None, gt=0),
    subscription_id: int | None = Query(default=None, gt=0),
    payment_method: str | None = None,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    query = db.query(Payment).filter(
        Payment.PaymentType == "subscription"
    )

    if member_id is not None:
        query = query.filter(Payment.Member_ID == member_id)

    if subscription_id is not None:
        query = query.filter(
            Payment.Subscription_ID == subscription_id
        )

    if payment_method:
        query = query.filter(
            Payment.PaymentMethod == payment_method
        )

    payments = query.order_by(
        Payment.PaymentDate.desc(),
        Payment.Payment_ID.desc()
    ).all()

    return [
        {
            "payment_id": payment.Payment_ID,
            "amount": payment.Amount,
            "payment_date": payment.PaymentDate,
            "member_id": payment.Member_ID,
            "payment_method": payment.PaymentMethod,
            "payment_type": payment.PaymentType,
            "subscription_id": payment.Subscription_ID,
            "description": payment.Description
        }
        for payment in payments
    ]


# -------------------------
# وضعیت مالی یک اشتراک
# -------------------------

@router.get("/subscriptions/{subscription_id}/balance")
def get_subscription_balance(
    subscription_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    subscription = db.query(MemberSubscription).filter(
        MemberSubscription.Subscription_ID == subscription_id
    ).first()

    if not subscription:
        raise HTTPException(
            status_code=404,
            detail="اشتراک موردنظر پیدا نشد."
        )

    return calculate_balance(db, subscription)


# -------------------------
# تاریخچه پرداخت‌های یک اشتراک
# -------------------------

@router.get("/subscriptions/{subscription_id}/history")
def get_subscription_payment_history(
    subscription_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    subscription = db.query(MemberSubscription).filter(
        MemberSubscription.Subscription_ID == subscription_id
    ).first()

    if not subscription:
        raise HTTPException(
            status_code=404,
            detail="اشتراک موردنظر پیدا نشد."
        )

    payments = db.query(Payment).filter(
        Payment.Subscription_ID == subscription_id,
        Payment.PaymentType == "subscription"
    ).order_by(
        Payment.PaymentDate.desc(),
        Payment.Payment_ID.desc()
    ).all()

    return {
        "balance": calculate_balance(db, subscription),
        "payments": [
            {
                "payment_id": payment.Payment_ID,
                "amount": payment.Amount,
                "payment_date": payment.PaymentDate,
                "payment_method": payment.PaymentMethod,
                "description": payment.Description
            }
            for payment in payments
        ]
    }
