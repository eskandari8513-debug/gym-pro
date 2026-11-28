
from datetime import date, datetime
from typing import Literal

from fastapi import APIRouter, Depends, HTTPException, Query
from pydantic import BaseModel, Field
from sqlalchemy import text
from sqlalchemy.orm import Session

from app.database import get_db
from app.models import User, Member
from app.security import require_roles


router = APIRouter(
    prefix="/api/attendance",
    tags=["حضور و غیاب"]
)


class AttendanceEvent(BaseModel):
    member_id: int = Field(gt=0)
    action_type: Literal["ورود", "خروج"]
    device_type: str = Field(default="مدیر", max_length=50)


def get_member(db: Session, member_id: int):
    member = (
        db.query(Member)
        .filter(Member.Member_ID == member_id)
        .first()
    )

    if not member:
        raise HTTPException(status_code=404, detail="عضو موردنظر پیدا نشد.")

    return member


def create_attendance_event(
    db: Session,
    member_id: int,
    action_type: str,
    device_type: str
):
    get_member(db, member_id)

    # آخرین رویداد عضو بررسی می‌شود تا ورود یا خروج تکراری ثبت نشود.
    last_event = db.execute(
        text("""
            SELECT ActionType
            FROM attendance
            WHERE Member_ID = :member_id
            ORDER BY AttendanceDate DESC, AttendanceTime DESC,
                     Attendance_ID DESC
            LIMIT 1
        """),
        {"member_id": member_id}
    ).mappings().first()

    if last_event:
        previous_action = last_event["ActionType"]

        if previous_action == action_type:
            if action_type == "ورود":
                raise HTTPException(
                    status_code=409,
                    detail="این عضو قبلاً وارد باشگاه شده و هنوز خروجی برای او ثبت نشده است."
                )

            raise HTTPException(
                status_code=409,
                detail="برای این عضو خروج ثبت نشده است یا قبلاً خارج شده است."
            )

    now = datetime.now()

    db.execute(
        text("""
            INSERT INTO attendance
                (Member_ID, AttendanceDate, AttendanceTime,
                 ActionType, DeviceType)
            VALUES
                (:member_id, :attendance_date, :attendance_time,
                 :action_type, :device_type)
        """),
        {
            "member_id": member_id,
            "attendance_date": now.date(),
            "attendance_time": now.time().replace(microsecond=0),
            "action_type": action_type,
            "device_type": device_type
        }
    )

    db.commit()

    return {
        "message": f"{action_type} عضو با موفقیت ثبت شد.",
        "member_id": member_id,
        "member_name": db.query(Member.FirstName)
            .filter(Member.Member_ID == member_id)
            .scalar(),
        "action_type": action_type,
        "attendance_date": now.date().isoformat(),
        "attendance_time": now.strftime("%H:%M:%S"),
        "device_type": device_type
    }


@router.get("/members")
def attendance_members(
    search: str = Query(default="", max_length=100),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    query = db.query(Member)

    if search.strip():
        term = f"%{search.strip()}%"
        from sqlalchemy import or_

        query = query.filter(
            or_(
                Member.FirstName.ilike(term),
                Member.National_ID.ilike(term),
                Member.PhoneNumber.ilike(term)
            )
        )

    members = query.order_by(Member.FirstName.asc()).limit(100).all()

    return {
        "members": [
            {
                "member_id": item.Member_ID,
                "first_name": item.FirstName,
                "phone_number": item.PhoneNumber
            }
            for item in members
        ]
    }


@router.get("/summary")
def attendance_summary(
    attendance_date: date = Query(default_factory=date.today, alias="date"),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    row = db.execute(
        text("""
            SELECT
                COUNT(*) AS total_events,
                SUM(CASE WHEN ActionType = 'ورود' THEN 1 ELSE 0 END) AS entries,
                SUM(CASE WHEN ActionType = 'خروج' THEN 1 ELSE 0 END) AS exits,
                COUNT(DISTINCT Member_ID) AS unique_members
            FROM attendance
            WHERE AttendanceDate = :attendance_date
        """),
        {"attendance_date": attendance_date}
    ).mappings().first()

    inside = db.execute(
        text("""
            SELECT COUNT(*)
            FROM (
                SELECT a.Member_ID, a.ActionType
                FROM attendance a
                INNER JOIN (
                    SELECT Member_ID, MAX(Attendance_ID) AS last_id
                    FROM attendance
                    WHERE AttendanceDate <= :attendance_date
                    GROUP BY Member_ID
                ) latest ON latest.last_id = a.Attendance_ID
                WHERE a.ActionType = 'ورود'
            ) current_inside
        """),
        {"attendance_date": attendance_date}
    ).scalar() or 0

    return {
        "date": attendance_date.isoformat(),
        "total_events": int(row["total_events"] or 0),
        "entries": int(row["entries"] or 0),
        "exits": int(row["exits"] or 0),
        "unique_members": int(row["unique_members"] or 0),
        "currently_inside": int(inside)
    }


@router.get("/records")
def attendance_records(
    attendance_date: date | None = Query(default=None, alias="date"),
    search: str = Query(default="", max_length=100),
    action_type: Literal["ورود", "خروج"] | None = None,
    skip: int = Query(default=0, ge=0),
    limit: int = Query(default=100, ge=1, le=500),
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    conditions = ["1 = 1"]
    params = {"skip": skip, "limit": limit}

    if attendance_date:
        conditions.append("a.AttendanceDate = :attendance_date")
        params["attendance_date"] = attendance_date

    if action_type:
        conditions.append("a.ActionType = :action_type")
        params["action_type"] = action_type

    if search.strip():
        conditions.append("""
            (
                m.FirstName LIKE :search
                OR m.National_ID LIKE :search
                OR m.PhoneNumber LIKE :search
            )
        """)
        params["search"] = f"%{search.strip()}%"

    where_clause = " AND ".join(conditions)

    total = db.execute(
        text(f"""
            SELECT COUNT(*)
            FROM attendance a
            INNER JOIN members m ON m.Member_ID = a.Member_ID
            WHERE {where_clause}
        """),
        params
    ).scalar() or 0

    rows = db.execute(
        text(f"""
            SELECT
                a.Attendance_ID AS attendance_id,
                a.Member_ID AS member_id,
                m.FirstName AS member_name,
                m.PhoneNumber AS phone_number,
                a.AttendanceDate AS attendance_date,
                a.AttendanceTime AS attendance_time,
                a.ActionType AS action_type,
                a.DeviceType AS device_type
            FROM attendance a
            INNER JOIN members m ON m.Member_ID = a.Member_ID
            WHERE {where_clause}
            ORDER BY a.AttendanceDate DESC,
                     a.AttendanceTime DESC,
                     a.Attendance_ID DESC
            LIMIT :limit OFFSET :skip
        """),
        params
    ).mappings().all()

    records = []
    for row in rows:
        item = dict(row)
        item["attendance_date"] = str(item["attendance_date"])
        item["attendance_time"] = str(item["attendance_time"])
        records.append(item)

    return {
        "total": int(total),
        "records": records
    }


@router.post("/event", status_code=201)
def register_attendance(
    data: AttendanceEvent,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    return create_attendance_event(
        db,
        data.member_id,
        data.action_type,
        data.device_type
    )


@router.post("/simulate", status_code=201)
def simulate_device_event(
    data: AttendanceEvent,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    # این مسیر فقط رویداد آزمایشی ثبت می‌کند و به دستگاه واقعی متصل نیست.
    return create_attendance_event(
        db,
        data.member_id,
        data.action_type,
        "شبیه‌ساز"
    )
