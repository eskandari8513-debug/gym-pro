
from datetime import date, datetime, timedelta
from decimal import Decimal

from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from sqlalchemy import func

from app.database import get_db
from app.models import (
    User,
    Member,
    MembershipPlan,
    MemberSubscription,
    Payment,
)
from app.schemas import (
    MembershipPlanCreate,
    MembershipPlanUpdate,
    SubscriptionCreate,
    SubscriptionCancel,
)
from app.security import require_roles


router = APIRouter(
    prefix="/api",
    tags=["مدیریت پلن‌ها و اشتراک‌ها"]
)


# -------------------------
# ابزارهای کمکی
# -------------------------

def plan_to_dict(plan):
    return {
        "plan_id": plan.Plan_ID,
        "plan_name": plan.PlanName,
        "membership_type": plan.MembershipType,
        "duration_days": plan.DurationDays,
        "price": float(plan.Price or 0),
        "description": plan.Description,
        "is_active": bool(plan.IsActive),
    }


def subscription_status(subscription):
    if subscription.Status == "cancelled":
        return "cancelled"

    today = date.today()

    if subscription.EndDate < today:
        return "expired"

    if subscription.StartDate > today:
        return "upcoming"

    return "active"


def subscription_to_dict(subscription, member=None, plan=None):
    return {
        "subscription_id": subscription.Subscription_ID,
        "member_id": subscription.Member_ID,
        "member_name": member.FirstName if member else None,
        "plan_id": subscription.Plan_ID,
        "plan_name": plan.PlanName if plan else None,
        "start_date": subscription.StartDate,
        "end_date": subscription.EndDate,
        "price": float(subscription.Price or 0),
        "status": subscription_status(subscription),
        "cancel_reason": subscription.CancelReason,
        "cancel_date": subscription.CancelDate,
    }


# -------------------------
# پلن‌های عضویت
# -------------------------

@router.get("/plans/")
def get_plans(
    include_inactive: bool = False,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    query = db.query(MembershipPlan)

    if not include_inactive:
        query = query.filter(MembershipPlan.IsActive == True)

    plans = query.order_by(
        MembershipPlan.Plan_ID.desc()
    ).all()

    return {
        "total": len(plans),
        "plans": [plan_to_dict(plan) for plan in plans]
    }


@router.post("/plans/", status_code=201)
def create_plan(
    data: MembershipPlanCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    plan_name = data.plan_name.strip()

    if not plan_name:
        raise HTTPException(
            status_code=400,
            detail="نام پلن نمی‌تواند خالی باشد."
        )

    plan = MembershipPlan(
        PlanName=plan_name,
        MembershipType=data.membership_type.strip(),
        DurationDays=data.duration_days,
        Price=data.price,
        Description=data.description,
        IsActive=True,
    )

    db.add(plan)
    db.commit()
    db.refresh(plan)

    return {
        "message": "پلن با موفقیت ثبت شد.",
        "plan": plan_to_dict(plan)
    }


@router.put("/plans/{plan_id}")
def update_plan(
    plan_id: int,
    data: MembershipPlanUpdate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    plan = db.query(MembershipPlan).filter(
        MembershipPlan.Plan_ID == plan_id
    ).first()

    if not plan:
        raise HTTPException(
            status_code=404,
            detail="پلن موردنظر پیدا نشد."
        )

    values = data.model_dump(exclude_unset=True)

    column_map = {
        "plan_name": "PlanName",
        "membership_type": "MembershipType",
        "duration_days": "DurationDays",
        "price": "Price",
        "description": "Description",
        "is_active": "IsActive",
    }

    for key, value in values.items():
        if key == "plan_name":
            value = value.strip()

            if not value:
                raise HTTPException(
                    status_code=400,
                    detail="نام پلن نمی‌تواند خالی باشد."
                )

        if key == "membership_type":
            value = value.strip()

        setattr(plan, column_map[key], value)

    db.commit()
    db.refresh(plan)

    return {
        "message": "پلن با موفقیت ویرایش شد.",
        "plan": plan_to_dict(plan)
    }


@router.patch("/plans/{plan_id}/deactivate")
def deactivate_plan(
    plan_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    plan = db.query(MembershipPlan).filter(
        MembershipPlan.Plan_ID == plan_id
    ).first()

    if not plan:
        raise HTTPException(
            status_code=404,
            detail="پلن موردنظر پیدا نشد."
        )

    plan.IsActive = False
    db.commit()

    return {"message": "پلن غیرفعال شد."}


# -------------------------
# اشتراک اعضا
# -------------------------

@router.get("/subscriptions/")
def get_subscriptions(
    member_id: int | None = None,
    status: str | None = Query(default=None),
    skip: int = Query(default=0, ge=0),
    limit: int = Query(default=50, ge=1, le=100),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    query = (
        db.query(MemberSubscription, Member, MembershipPlan)
        .join(Member, Member.Member_ID == MemberSubscription.Member_ID)
        .join(
            MembershipPlan,
            MembershipPlan.Plan_ID == MemberSubscription.Plan_ID
        )
    )

    if member_id is not None:
        query = query.filter(
            MemberSubscription.Member_ID == member_id
        )

    rows = query.order_by(
        MemberSubscription.Subscription_ID.desc()
    ).all()

    # مجموع پرداخت‌های ثبت‌شده برای هر اشتراک
    paid_rows = (
        db.query(
            Payment.Subscription_ID,
            func.coalesce(func.sum(Payment.Amount), 0)
        )
        .filter(
            Payment.PaymentType == "subscription",
            Payment.Subscription_ID.isnot(None)
        )
        .group_by(Payment.Subscription_ID)
        .all()
    )
    paid_by_subscription = {
        subscription_id: Decimal(str(total_paid or 0))
        for subscription_id, total_paid in paid_rows
    }

    results = []

    for subscription, member, plan in rows:
        item = subscription_to_dict(
            subscription, member, plan
        )

        total_price = Decimal(str(subscription.Price or 0))
        total_paid = paid_by_subscription.get(
            subscription.Subscription_ID,
            Decimal("0")
        )
        remaining_debt = max(total_price - total_paid, Decimal("0"))

        if total_paid <= 0:
            payment_status = "unpaid"
        elif total_paid < total_price:
            payment_status = "partial"
        elif total_paid == total_price:
            payment_status = "paid"
        else:
            payment_status = "overpaid"

        item.update({
            "total_price": float(total_price),
            "total_paid": float(total_paid),
            "remaining_debt": float(remaining_debt),
            "payment_status": payment_status,
        })

        if status and item["status"] != status:
            continue

        results.append(item)

    total = len(results)
    results = results[skip:skip + limit]

    return {
        "total": total,
        "subscriptions": results
    }


# -------------------------
# ثبت اشتراک همراه با پرداخت اولیه
# -------------------------

@router.post("/subscriptions/", status_code=201)
def create_subscription(
    data: SubscriptionCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    member = db.query(Member).filter(
        Member.Member_ID == data.member_id
    ).first()

    if not member:
        raise HTTPException(
            status_code=404,
            detail="عضو موردنظر پیدا نشد."
        )

    plan = db.query(MembershipPlan).filter(
        MembershipPlan.Plan_ID == data.plan_id
    ).first()

    if not plan or not plan.IsActive:
        raise HTTPException(
            status_code=404,
            detail="پلن موردنظر پیدا نشد یا غیرفعال است."
        )

    if data.start_date < date.today():
        raise HTTPException(
            status_code=400,
            detail="تاریخ شروع اشتراک نمی‌تواند در گذشته باشد."
        )

    end_date = data.start_date + timedelta(
        days=plan.DurationDays - 1
    )

    # جلوگیری از ثبت اشتراک هم‌پوشان
    overlapping = db.query(MemberSubscription).filter(
        MemberSubscription.Member_ID == data.member_id,
        MemberSubscription.Status != "cancelled",
        MemberSubscription.StartDate <= end_date,
        MemberSubscription.EndDate >= data.start_date,
    ).first()

    if overlapping:
        raise HTTPException(
            status_code=409,
            detail="این عضو در بازه انتخاب‌شده اشتراک دیگری دارد."
        )

    final_price = Decimal(
        str(data.price if data.price is not None else plan.Price)
    )

    initial_payment = Decimal(
        str(data.initial_payment_amount or 0)
    )

    if final_price < 0:
        raise HTTPException(
            status_code=400,
            detail="مبلغ اشتراک نمی‌تواند منفی باشد."
        )

    if initial_payment < 0:
        raise HTTPException(
            status_code=400,
            detail="مبلغ پرداخت اولیه نمی‌تواند منفی باشد."
        )

    if initial_payment > final_price:
        raise HTTPException(
            status_code=400,
            detail="مبلغ پرداخت اولیه نمی‌تواند بیشتر از مبلغ اشتراک باشد."
        )

    subscription = MemberSubscription(
        Member_ID=data.member_id,
        Plan_ID=data.plan_id,
        StartDate=data.start_date,
        EndDate=end_date,
        Price=final_price,
        Status="active",
        CreatedAt=datetime.now(),
    )

    # بررسی مقدار تاریخ ایجاد اشتراک
    print("TEST CreatedAt:", subscription.CreatedAt)
    print("TEST Model:", MemberSubscription.__module__)

    try:
        db.add(subscription)

        # ایجاد شناسه اشتراک
        db.flush()

        # ثبت پرداخت اولیه
        if initial_payment > 0:
            payment = Payment(
                Amount=initial_payment,
                PaymentDate=data.initial_payment_date or date.today(),
                Member_ID=data.member_id,
                PaymentMethod=data.initial_payment_method,
                PaymentType="subscription",
                Subscription_ID=subscription.Subscription_ID,
                ServicePurchase_ID=None,
                Description=(
                    data.initial_payment_description
                    or "پرداخت اولیه بابت ثبت اشتراک"
                ),
            )

            db.add(payment)

        # ذخیره اشتراک و پرداخت در یک تراکنش
        db.commit()
        db.refresh(subscription)

    except Exception as e:
        db.rollback()

        print("SUBSCRIPTION ERROR:", repr(e))

        raise HTTPException(
            status_code=500,
            detail="ثبت اشتراک یا پرداخت اولیه با خطا مواجه شد. هیچ‌کدام ذخیره نشدند."
        )

    return {
        "message": "اشتراک با موفقیت ثبت شد.",
        "subscription": subscription_to_dict(
            subscription, member, plan
        ),
        "initial_payment": {
            "amount": float(initial_payment),
            "status": (
                "paid"
                if initial_payment == final_price and final_price > 0
                else "partially_paid"
                if initial_payment > 0
                else "unpaid"
            ),
        }
    }


# -------------------------
# لغو اشتراک
# -------------------------

@router.patch("/subscriptions/{subscription_id}/cancel")
def cancel_subscription(
    subscription_id: int,
    data: SubscriptionCancel,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    subscription = db.query(MemberSubscription).filter(
        MemberSubscription.Subscription_ID == subscription_id
    ).first()

    if not subscription:
        raise HTTPException(
            status_code=404,
            detail="اشتراک موردنظر پیدا نشد."
        )

    if subscription.Status == "cancelled":
        raise HTTPException(
            status_code=400,
            detail="این اشتراک قبلاً لغو شده است."
        )

    subscription.Status = "cancelled"
    subscription.CancelReason = data.reason.strip()
    subscription.CancelDate = datetime.now()

    db.commit()

    return {"message": "اشتراک با موفقیت لغو شد."}
