from fastapi import APIRouter, Depends
from sqlalchemy.orm import Session
from sqlalchemy import text
from datetime import date, timedelta
from app.database import get_db
from app.models import User, Member, MemberSubscription, WorkoutLog
from app.security import require_roles

router = APIRouter(prefix="/api/alerts", tags=["هشدارها"])

@router.get("/dashboard")
def get_dashboard_alerts(
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    today = date.today()
    in_7_days = today + timedelta(days=7)
    in_30_days_ago = today - timedelta(days=30)

    # 1. اشتراک‌های در حال انقضا (تا ۷ روز آینده)
    expiring = db.query(MemberSubscription).filter(
        MemberSubscription.Status == "active",
        MemberSubscription.EndDate >= today,
        MemberSubscription.EndDate <= in_7_days
    ).all()

    expiring_list = []
    for sub in expiring:
        member = db.query(Member).filter(Member.Member_ID == sub.Member_ID).first()
        if member:
            expiring_list.append({
                "member_id": member.Member_ID,
                "member_name": member.FirstName,
                "end_date": str(sub.EndDate),
                "days_left": (sub.EndDate - today).days
            })

    # 2. بدهی‌های معوق
    debt_rows = db.execute(text("""
        SELECT m.Member_ID, m.FirstName, 
               COALESCE(SUM(s.Price), 0) - COALESCE(SUM(p.Amount), 0) AS debt
        FROM members m
        JOIN member_subscriptions s ON s.Member_ID = m.Member_ID
        LEFT JOIN payments p ON p.Subscription_ID = s.Subscription_ID AND p.PaymentType = 'subscription'
        WHERE s.Status = 'active'
        GROUP BY m.Member_ID, m.FirstName
        HAVING debt > 0
        ORDER BY debt DESC
        LIMIT 10
    """)).mappings().all()

    debt_list = [{"member_id": r["Member_ID"], "member_name": r["FirstName"], "debt": float(r["debt"])} for r in debt_rows]

    # 3. شاگردان غیرفعال (۳۰ روز اخیر)
    inactive = db.query(Member).filter(
        ~Member.Member_ID.in_(
            db.query(WorkoutLog.Member_ID).filter(WorkoutLog.LogDate >= in_30_days_ago)
        )
    ).limit(10).all()

    inactive_list = [{"member_id": m.Member_ID, "member_name": m.FirstName} for m in inactive]

    # 4. تولدهای امروز
    birthdays = db.query(Member).filter(
        text("DATE_FORMAT(DateOfBirth, '%m-%d') = DATE_FORMAT(CURDATE(), '%m-%d')")
    ).all()

    birthday_list = [{"member_id": m.Member_ID, "member_name": m.FirstName} for m in birthdays]

    return {
        "expiring_subscriptions": expiring_list,
        "debts": debt_list,
        "inactive_members": inactive_list,
        "birthdays": birthday_list
    }