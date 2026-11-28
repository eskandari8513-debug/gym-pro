from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from datetime import date
from typing import Optional
from pydantic import BaseModel
from app.database import get_db
from app.models import User, Member, Trainer, Review, Complaint
from app.security import require_roles

router = APIRouter(prefix="/api/reviews", tags=["نظرسنجی و شکایات"])

# ===========================
# اسکیماها
# ===========================
class ReviewCreate(BaseModel):
    member_id: int
    trainer_id: Optional[int] = None
    rating: int
    comment: Optional[str] = None
    review_type: str = "trainer"

class ComplaintCreate(BaseModel):
    member_id: int
    subject: str
    description: Optional[str] = None
    priority: str = "normal"

class ComplaintUpdate(BaseModel):
    status: Optional[str] = None
    response: Optional[str] = None

# ===========================
# API نظرات
# ===========================

@router.post("/")
def create_review(
    data: ReviewCreate,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("member", "admin", "trainer"))
):
    if data.rating < 1 or data.rating > 5:
        raise HTTPException(status_code=400, detail="امتیاز باید بین ۱ تا ۵ باشد")
    
    review = Review(
        Member_ID=data.member_id,
        Trainer_ID=data.trainer_id,
        Rating=data.rating,
        Comment=data.comment,
        ReviewType=data.review_type
    )
    db.add(review)
    db.commit()
    return {"message": "نظر شما با موفقیت ثبت شد"}

@router.get("/trainer/{trainer_id}")
def get_trainer_reviews(
    trainer_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer"))
):
    reviews = db.query(Review).filter(Review.Trainer_ID == trainer_id).all()
    if not reviews:
        return {"reviews": [], "average": 0, "count": 0}
    
    total = sum(r.Rating for r in reviews)
    average = round(total / len(reviews), 1)
    
    result = []
    for r in reviews:
        member = db.query(Member).filter(Member.Member_ID == r.Member_ID).first()
        result.append({
            "review_id": r.Review_ID,
            "member_name": member.FirstName if member else "ناشناس",
            "rating": r.Rating,
            "comment": r.Comment,
            "created_at": str(r.CreatedAt) if r.CreatedAt else None
        })
    
    return {"reviews": result, "average": average, "count": len(reviews)}

# ===========================
# API شکایات
# ===========================

@router.post("/complaints")
def create_complaint(
    data: ComplaintCreate,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("member", "admin", "trainer"))
):
    complaint = Complaint(
        Member_ID=data.member_id,
        Subject=data.subject,
        Description=data.description,
        Priority=data.priority
    )
    db.add(complaint)
    db.commit()
    return {"message": "شکایت شما با موفقیت ثبت شد", "complaint_id": complaint.Complaint_ID}

@router.get("/complaints")
def get_all_complaints(
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    complaints = db.query(Complaint).order_by(Complaint.CreatedAt.desc()).all()
    result = []
    for c in complaints:
        member = db.query(Member).filter(Member.Member_ID == c.Member_ID).first()
        result.append({
            "complaint_id": c.Complaint_ID,
            "member_name": member.FirstName if member else "ناشناس",
            "subject": c.Subject,
            "description": c.Description,
            "priority": c.Priority,
            "status": c.Status,
            "response": c.Response,
            "created_at": str(c.CreatedAt) if c.CreatedAt else None
        })
    return {"complaints": result}

@router.put("/complaints/{complaint_id}")
def update_complaint(
    complaint_id: int,
    data: ComplaintUpdate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin"))
):
    complaint = db.query(Complaint).filter(Complaint.Complaint_ID == complaint_id).first()
    if not complaint:
        raise HTTPException(status_code=404, detail="شکایت پیدا نشد")
    
    if data.status:
        complaint.Status = data.status
    if data.response is not None:
        complaint.Response = data.response
    
    db.commit()
    return {"message": "شکایت بروزرسانی شد"}

@router.get("/my-complaints/{member_id}")
def get_my_complaints(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("member", "admin", "trainer"))
):
    complaints = db.query(Complaint).filter(Complaint.Member_ID == member_id).order_by(Complaint.CreatedAt.desc()).all()
    result = []
    for c in complaints:
        result.append({
            "complaint_id": c.Complaint_ID,
            "subject": c.Subject,
            "description": c.Description,
            "status": c.Status,
            "response": c.Response,
            "created_at": str(c.CreatedAt) if c.CreatedAt else None
        })
    return {"complaints": result}