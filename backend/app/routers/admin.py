from datetime import date

from fastapi import APIRouter, Depends, HTTPException, Query
from sqlalchemy.orm import Session
from sqlalchemy import text

from app.database import get_db
from app.models import User
from app.security import require_roles


router = APIRouter(prefix="/api/admin", tags=["مدیریت"])


def get_count(db: Session, query: str, params: dict | None = None):
    try:
        result = db.execute(text(query), params or {}).scalar()
        return int(result or 0)
    except Exception:
        return 0


def get_amount(db: Session, query: str, params: dict | None = None):
    try:
        result = db.execute(text(query), params or {}).scalar()
        return float(result or 0)
    except Exception:
        return 0.0


def get_income_for_period(db: Session, start_date: date | None, end_date: date | None):
    conditions = ["PaymentDate IS NOT NULL"]
    params = {}

    if start_date:
        conditions.append("PaymentDate >= :start_date")
        params["start_date"] = start_date

    if end_date:
        conditions.append("PaymentDate <= :end_date")
        params["end_date"] = end_date

    where_clause = " AND ".join(conditions)

    return get_amount(
        db,
        f"SELECT COALESCE(SUM(Amount), 0) FROM payments WHERE {where_clause}",
        params,
    )


def get_outstanding_debt(db: Session):
    """محاسبه بدهی باقی‌مانده اشتراک‌ها و خدمات فعال، بدون منفی شدن بدهی هر مورد."""
    subscription_debt = get_amount(
        db,
        """
        SELECT COALESCE(SUM(
            GREATEST(s.Price - COALESCE(p.TotalPaid, 0), 0)
        ), 0)
        FROM member_subscriptions s
        LEFT JOIN (
            SELECT Subscription_ID, SUM(Amount) AS TotalPaid
            FROM payments
            WHERE Subscription_ID IS NOT NULL
              AND PaymentType = 'subscription'
            GROUP BY Subscription_ID
        ) p ON p.Subscription_ID = s.Subscription_ID
        """,
    )

    service_debt = get_amount(
        db,
        """
        SELECT COALESCE(SUM(
            GREATEST(sp.Price - COALESCE(p.TotalPaid, 0), 0)
        ), 0)
        FROM member_service_purchases sp
        LEFT JOIN (
            SELECT ServicePurchase_ID, SUM(Amount) AS TotalPaid
            FROM payments
            WHERE ServicePurchase_ID IS NOT NULL
            GROUP BY ServicePurchase_ID
        ) p ON p.ServicePurchase_ID = sp.Purchase_ID
        WHERE LOWER(COALESCE(sp.Status, 'active')) = 'active'
        """,
    )

    return {
        "subscriptions": subscription_debt,
        "services": service_debt,
        "total": subscription_debt + service_debt,
    }


@router.get("/users-count")
def users_count(
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    return {"count": db.query(User).count()}


@router.get("/dashboard")
def admin_dashboard(
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    # تعداد اعضا، مربیان و کارکنان
    members = get_count(db, "SELECT COUNT(*) FROM members")
    trainers = get_count(db, "SELECT COUNT(*) FROM trainers")
    employees = get_count(db, "SELECT COUNT(*) FROM employees")

    # تعداد اشتراک‌های فعال
    active_subscriptions = get_count(
        db,
        """
        SELECT COUNT(*)
        FROM member_subscriptions
        WHERE LOWER(Status) = 'active'
          AND EndDate >= CURDATE()
        """,
    )

    # تعداد حضورهای امروز
    attendance_today = get_count(
        db,
        """
        SELECT COUNT(*)
        FROM attendance
        WHERE DATE(AttendanceDate) = CURDATE()
        """,
    )

    # تعداد پلن‌ها و خدمات فعال
    active_plans = get_count(
        db,
        "SELECT COUNT(*) FROM membership_plans WHERE IsActive = 1",
    )
    active_services = get_count(
        db,
        "SELECT COUNT(*) FROM additional_services WHERE IsActive = 1",
    )

    # درآمد کل، امروز، این هفته و ماه جاری
    total_income = get_amount(
        db,
        "SELECT COALESCE(SUM(Amount), 0) FROM payments",
    )
    daily_income = get_amount(
        db,
        """
        SELECT COALESCE(SUM(Amount), 0)
        FROM payments
        WHERE PaymentDate = CURDATE()
        """,
    )
    weekly_income = get_amount(
        db,
        """
        SELECT COALESCE(SUM(Amount), 0)
        FROM payments
        WHERE PaymentDate IS NOT NULL
          AND YEARWEEK(PaymentDate, 1) = YEARWEEK(CURDATE(), 1)
        """,
    )
    monthly_income = get_amount(
        db,
        """
        SELECT COALESCE(SUM(Amount), 0)
        FROM payments
        WHERE YEAR(PaymentDate) = YEAR(CURDATE())
          AND MONTH(PaymentDate) = MONTH(CURDATE())
        """,
    )

    debt = get_outstanding_debt(db)

    # تفکیک درآمد بر اساس روش پرداخت
    payment_methods = []
    try:
        rows = db.execute(
            text(
                """
                SELECT
                    COALESCE(PaymentMethod, 'نامشخص') AS PaymentMethod,
                    COALESCE(SUM(Amount), 0) AS TotalAmount,
                    COUNT(*) AS PaymentCount
                FROM payments
                GROUP BY PaymentMethod
                ORDER BY TotalAmount DESC
                """
            )
        ).mappings().all()
        payment_methods = [dict(row) for row in rows]
        for item in payment_methods:
            item["TotalAmount"] = float(item["TotalAmount"] or 0)
            item["PaymentCount"] = int(item["PaymentCount"] or 0)
    except Exception:
        payment_methods = []

    # آخرین پرداخت‌ها
    recent_payments = []
    try:
        rows = db.execute(
            text(
                """
                SELECT
                    p.Payment_ID,
                    p.Amount,
                    p.PaymentDate,
                    p.PaymentMethod,
                    p.PaymentType,
                    COALESCE(m.FirstName, '—') AS MemberName
                FROM payments p
                LEFT JOIN members m ON m.Member_ID = p.Member_ID
                ORDER BY p.PaymentDate DESC, p.Payment_ID DESC
                LIMIT 6
                """
            )
        ).mappings().all()

        recent_payments = [dict(row) for row in rows]
        for payment in recent_payments:
            payment["Amount"] = float(payment["Amount"] or 0)
            if payment["PaymentDate"]:
                payment["PaymentDate"] = str(payment["PaymentDate"])
    except Exception:
        recent_payments = []

    return {
        "counts": {
            "members": members,
            "trainers": trainers,
            "employees": employees,
            "active_subscriptions": active_subscriptions,
            "attendance_today": attendance_today,
            "active_plans": active_plans,
            "active_services": active_services,
        },
        "income": {
            "total": total_income,
            "daily": daily_income,
            "weekly": weekly_income,
            "monthly": monthly_income,
        },
        "debt": debt,
        "payment_methods": payment_methods,
        "recent_payments": recent_payments,
    }


@router.get("/financial-report")
def financial_report(
    start_date: date | None = Query(default=None),
    end_date: date | None = Query(default=None),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin")),
):
    """گزارش درآمد در بازه دلخواه؛ تاریخ‌ها به میلادی و با قالب YYYY-MM-DD ارسال شوند."""
    if start_date and end_date and end_date < start_date:
        raise HTTPException(
            status_code=400,
            detail="تاریخ پایان نمی‌تواند قبل از تاریخ شروع باشد.",
        )

    total_income = get_income_for_period(db, start_date, end_date)

    method_rows = db.execute(
        text(
            """
            SELECT
                COALESCE(PaymentMethod, 'نامشخص') AS payment_method,
                COALESCE(SUM(Amount), 0) AS total_amount,
                COUNT(*) AS payment_count
            FROM payments
            WHERE PaymentDate IS NOT NULL
              AND (:start_date IS NULL OR PaymentDate >= :start_date)
              AND (:end_date IS NULL OR PaymentDate <= :end_date)
            GROUP BY PaymentMethod
            ORDER BY total_amount DESC
            """
        ),
        {"start_date": start_date, "end_date": end_date},
    ).mappings().all()

    payment_rows = db.execute(
        text(
            """
            SELECT
                p.Payment_ID AS payment_id,
                p.Amount AS amount,
                p.PaymentDate AS payment_date,
                p.PaymentMethod AS payment_method,
                p.PaymentType AS payment_type,
                p.Member_ID AS member_id,
                COALESCE(m.FirstName, '—') AS member_name,
                p.Description AS description
            FROM payments p
            LEFT JOIN members m ON m.Member_ID = p.Member_ID
            WHERE p.PaymentDate IS NOT NULL
              AND (:start_date IS NULL OR p.PaymentDate >= :start_date)
              AND (:end_date IS NULL OR p.PaymentDate <= :end_date)
            ORDER BY p.PaymentDate DESC, p.Payment_ID DESC
            """
        ),
        {"start_date": start_date, "end_date": end_date},
    ).mappings().all()

    payments = []
    for row in payment_rows:
        item = dict(row)
        item["amount"] = float(item["amount"] or 0)
        if item["payment_date"]:
            item["payment_date"] = str(item["payment_date"])
        payments.append(item)

    methods = []
    for row in method_rows:
        item = dict(row)
        item["total_amount"] = float(item["total_amount"] or 0)
        item["payment_count"] = int(item["payment_count"] or 0)
        methods.append(item)

    return {
        "period": {
            "start_date": str(start_date) if start_date else None,
            "end_date": str(end_date) if end_date else None,
        },
        "total_income": total_income,
        "outstanding_debt": get_outstanding_debt(db),
        "payment_methods": methods,
        "payments": payments,
    }
