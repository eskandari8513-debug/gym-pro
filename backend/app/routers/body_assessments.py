from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from datetime import date
from typing import Optional
from pydantic import BaseModel
from decimal import Decimal

from app.database import get_db
from app.models import User, Member, BodyAssessment
from app.security import require_roles

router = APIRouter(prefix="/api/body-assessments", tags=["تحلیل بدن"])

# ===========================
# اسکیماها
# ===========================

class BodyAssessmentCreate(BaseModel):
    member_id: int
    assessment_date: date
    weight: Optional[Decimal] = None
    height: Optional[Decimal] = None
    body_fat: Optional[Decimal] = None
    chest: Optional[Decimal] = None
    waist: Optional[Decimal] = None
    hips: Optional[Decimal] = None
    arm: Optional[Decimal] = None
    thigh: Optional[Decimal] = None
    notes: Optional[str] = None

# ===========================
# API ها
# ===========================

@router.post("/")
def create_assessment(
    data: BodyAssessmentCreate,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer"))
):
    member = db.query(Member).filter(Member.Member_ID == data.member_id).first()
    if not member:
        raise HTTPException(status_code=404, detail="عضو پیدا نشد")

    new_assessment = BodyAssessment(
        Member_ID=data.member_id,
        AssessmentDate=data.assessment_date,
        Weight=data.weight,
        Height=data.height,
        BodyFat=data.body_fat,
        Chest=data.chest,
        Waist=data.waist,
        Hips=data.hips,
        Arm=data.arm,
        Thigh=data.thigh,
        Notes=data.notes,
        RecordedBy=user.User_ID
    )
    db.add(new_assessment)
    db.commit()
    db.refresh(new_assessment)

    return {
        "message": "ارزیابی بدن با موفقیت ثبت شد",
        "assessment_id": new_assessment.Assessment_ID
    }


@router.get("/member/{member_id}")
def get_member_assessments(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    assessments = db.query(BodyAssessment).filter(
        BodyAssessment.Member_ID == member_id
    ).order_by(BodyAssessment.AssessmentDate.desc()).all()

    result = []
    for a in assessments:
        result.append({
            "assessment_id": a.Assessment_ID,
            "assessment_date": str(a.AssessmentDate),
            "weight": float(a.Weight) if a.Weight else None,
            "height": float(a.Height) if a.Height else None,
            "body_fat": float(a.BodyFat) if a.BodyFat else None,
            "chest": float(a.Chest) if a.Chest else None,
            "waist": float(a.Waist) if a.Waist else None,
            "hips": float(a.Hips) if a.Hips else None,
            "arm": float(a.Arm) if a.Arm else None,
            "thigh": float(a.Thigh) if a.Thigh else None,
            "notes": a.Notes,
            "created_at": str(a.CreatedAt) if a.CreatedAt else None
        })

    return {"assessments": result}


@router.delete("/{assessment_id}")
def delete_assessment(
    assessment_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    assessment = db.query(BodyAssessment).filter(BodyAssessment.Assessment_ID == assessment_id).first()
    if not assessment:
        raise HTTPException(status_code=404, detail="ارزیابی پیدا نشد")
    
    db.delete(assessment)
    db.commit()
    return {"message": "ارزیابی بدن حذف شد"}