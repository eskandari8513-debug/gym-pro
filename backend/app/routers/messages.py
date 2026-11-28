from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from typing import Optional
from pydantic import BaseModel
from app.database import get_db
from app.models import User
from app.security import require_roles
from sqlalchemy import text

router = APIRouter(prefix="/api/messages", tags=["پیام‌رسان"])

class MessageCreate(BaseModel):
    receiver_id: int
    subject: Optional[str] = None
    body: str

@router.post("/")
def send_message(
    data: MessageCreate,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    db.execute(text("""
        INSERT INTO messages (Sender_ID, Receiver_ID, Subject, Body)
        VALUES (:sender, :receiver, :subject, :body)
    """), {
        "sender": user.User_ID,
        "receiver": data.receiver_id,
        "subject": data.subject,
        "body": data.body
    })
    db.commit()
    return {"message": "پیام با موفقیت ارسال شد"}

@router.get("/inbox")
def get_inbox(
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    rows = db.execute(text("""
        SELECT m.Message_ID, m.Sender_ID, m.Subject, m.Body, m.IsRead, m.CreatedAt,
               u.FullName as SenderName
        FROM messages m
        JOIN users u ON u.User_ID = m.Sender_ID
        WHERE m.Receiver_ID = :user_id
        ORDER BY m.CreatedAt DESC
    """), {"user_id": user.User_ID}).mappings().all()

    messages = [{
        "message_id": r["Message_ID"],
        "sender_name": r["SenderName"],
        "subject": r["Subject"],
        "body": r["Body"],
        "is_read": bool(r["IsRead"]),
        "created_at": str(r["CreatedAt"]) if r["CreatedAt"] else None
    } for r in rows]

    unread_count = sum(1 for m in messages if not m["is_read"])

    return {"messages": messages, "unread_count": unread_count}

@router.get("/sent")
def get_sent(
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    rows = db.execute(text("""
        SELECT m.Message_ID, m.Receiver_ID, m.Subject, m.Body, m.IsRead, m.CreatedAt,
               u.FullName as ReceiverName
        FROM messages m
        JOIN users u ON u.User_ID = m.Receiver_ID
        WHERE m.Sender_ID = :user_id
        ORDER BY m.CreatedAt DESC
    """), {"user_id": user.User_ID}).mappings().all()

    messages = [{
        "message_id": r["Message_ID"],
        "receiver_name": r["ReceiverName"],
        "subject": r["Subject"],
        "body": r["Body"],
        "is_read": bool(r["IsRead"]),
        "created_at": str(r["CreatedAt"]) if r["CreatedAt"] else None
    } for r in rows]

    return {"messages": messages}

@router.put("/{message_id}/read")
def mark_as_read(
    message_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    db.execute(text("""
        UPDATE messages SET IsRead = 1 
        WHERE Message_ID = :msg_id AND Receiver_ID = :user_id
    """), {"msg_id": message_id, "user_id": user.User_ID})
    db.commit()
    return {"message": "پیام خوانده شد"}

@router.get("/contacts")
def get_contacts(
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    # لیست کاربرانی که می‌توان به آن‌ها پیام داد
    if user.Role == "member":
        # شاگرد فقط به مربی خودش و مدیر
        rows = db.execute(text("""
            SELECT u.User_ID, u.FullName, u.Role
            FROM users u
            WHERE u.Role = 'admin'
            UNION
            SELECT u.User_ID, u.FullName, u.Role
            FROM users u
            JOIN trainers t ON t.User_ID = u.User_ID
            JOIN members m ON m.Trainer_ID = t.Trainer_ID
            WHERE m.User_ID = :user_id
        """), {"user_id": user.User_ID}).mappings().all()
    else:
        # مربی و مدیر به همه
        rows = db.execute(text("""
            SELECT User_ID, FullName, Role FROM users
            WHERE User_ID != :user_id AND IsActive = 1
        """), {"user_id": user.User_ID}).mappings().all()

    contacts = [{"user_id": r["User_ID"], "full_name": r["FullName"], "role": r["Role"]} for r in rows]
    return {"contacts": contacts}