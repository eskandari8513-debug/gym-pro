from fastapi import APIRouter, Depends
from sqlalchemy.orm import Session
from datetime import date, timedelta
from app.database import get_db
from app.models import User, WorkoutLog
from app.security import require_roles

router = APIRouter(prefix="/api/gamification", tags=["گیمیفیکیشن"])

@router.get("/member/{member_id}")
def get_member_stats(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    logs = db.query(WorkoutLog).filter(
        WorkoutLog.Member_ID == member_id,
        WorkoutLog.IsCompleted == True
    ).order_by(WorkoutLog.LogDate.desc()).all()

    total_workouts = len(logs)
    points = total_workouts * 10

    if total_workouts >= 100:
        badge = {"name": "نشان طلایی", "icon": "🥇", "color": "#fbbf24"}
    elif total_workouts >= 30:
        badge = {"name": "نشان نقره‌ای", "icon": "🥈", "color": "#94a3b8"}
    elif total_workouts >= 10:
        badge = {"name": "نشان برنزی", "icon": "🥉", "color": "#d97706"}
    else:
        badge = {"name": "تازه‌کار", "icon": "🌱", "color": "#10b981"}

    streak = 0
    if logs:
        dates = sorted(set([log.LogDate for log in logs]), reverse=True)
        today = date.today()
        
        if dates and (dates[0] == today or dates[0] == today - timedelta(days=1)):
            streak = 1
            for i in range(1, len(dates)):
                if dates[i] == dates[i-1] - timedelta(days=1):
                    streak += 1
                else:
                    break

    return {
        "total_workouts": total_workouts,
        "points": points,
        "badge": badge,
        "streak": streak
    }