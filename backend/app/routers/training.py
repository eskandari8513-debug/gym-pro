from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from datetime import date
from typing import List, Optional
from pydantic import BaseModel

from app.database import get_db
from app.models import User, Member, TrainingPlan, Exercise, NutritionPlan, WorkoutLog
from app.security import require_roles

router = APIRouter(prefix="/api/training", tags=["برنامه تمرینی و تغذیه"])


# ===========================
# اسکیماهای Pydantic
# ===========================

class ExerciseCreate(BaseModel):
    day_of_week: str
    exercise_name: str
    sets: Optional[int] = None
    reps: Optional[str] = None
    weight: Optional[str] = None
    rest_time: Optional[str] = None
    notes: Optional[str] = None


class TrainingPlanCreate(BaseModel):
    member_id: int
    trainer_id: Optional[int] = None
    title: str
    description: Optional[str] = None
    start_date: date
    end_date: Optional[date] = None
    exercises: List[ExerciseCreate] = []


# ===========================
# API ها
# ===========================

@router.post("/plans")
def create_training_plan(
    data: TrainingPlanCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    member = db.query(Member).filter(Member.Member_ID == data.member_id).first()
    if not member:
        raise HTTPException(status_code=404, detail="عضو پیدا نشد")

    new_plan = TrainingPlan(
        Member_ID=data.member_id,
        Trainer_ID=data.trainer_id,
        Title=data.title,
        Description=data.description,
        StartDate=data.start_date,
        EndDate=data.end_date,
        Status="active"
    )
    db.add(new_plan)
    db.flush()

    for ex in data.exercises:
        new_ex = Exercise(
            Plan_ID=new_plan.Plan_ID,
            DayOfWeek=ex.day_of_week,
            ExerciseName=ex.exercise_name,
            Sets=ex.sets,
            Reps=ex.reps,
            Weight=ex.weight,
            RestTime=ex.rest_time,
            Notes=ex.notes
        )
        db.add(new_ex)

    db.commit()
    return {"message": "برنامه تمرینی با موفقیت ثبت شد", "plan_id": new_plan.Plan_ID}


@router.get("/plans/member/{member_id}")
def get_member_plans(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    plans = db.query(TrainingPlan).filter(TrainingPlan.Member_ID == member_id).all()
    result = []
    for plan in plans:
        exercises = db.query(Exercise).filter(Exercise.Plan_ID == plan.Plan_ID).all()
        
        # بررسی وضعیت انجام برنامه توسط عضو
        is_completed = False
        if user.Role == "member":
            log = db.query(WorkoutLog).filter(
                WorkoutLog.Member_ID == member_id,
                WorkoutLog.Plan_ID == plan.Plan_ID,
                WorkoutLog.IsCompleted == True
            ).first()
            if log:
                is_completed = True
        
        result.append({
            "plan_id": plan.Plan_ID,
            "title": plan.Title,
            "description": plan.Description,
            "start_date": plan.StartDate,
            "end_date": plan.EndDate,
            "status": plan.Status,
            "is_completed": is_completed,
            "exercises": [
                {
                    "id": e.Exercise_ID,
                    "day": e.DayOfWeek,
                    "name": e.ExerciseName,
                    "sets": e.Sets,
                    "reps": e.Reps,
                    "weight": e.Weight,
                    "rest": e.RestTime,
                    "notes": e.Notes
                } for e in exercises
            ]
        })
    return {"plans": result}


@router.post("/workout-log")
def log_workout(
    member_id: int,
    plan_id: int,
    is_completed: bool,
    notes: Optional[str] = None,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("member", "admin", "trainer"))
):
    log = WorkoutLog(
        Member_ID=member_id,
        Plan_ID=plan_id,
        LogDate=date.today(),
        IsCompleted=is_completed,
        MemberNotes=notes
    )
    db.add(log)
    db.commit()
    return {"message": "گزارش تمرین ثبت شد"}


# 👇👇👇 این بخش جدید است (API گزارش‌ها) 👇👇👇
@router.get("/workout-logs/member/{member_id}")
def get_member_workout_logs(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    logs = db.query(WorkoutLog).filter(
        WorkoutLog.Member_ID == member_id
    ).order_by(WorkoutLog.CreatedAt.desc()).all()
    
    result = []
    for log in logs:
        plan = db.query(TrainingPlan).filter(TrainingPlan.Plan_ID == log.Plan_ID).first()
        result.append({
            "log_id": log.Log_ID,
            "plan_id": log.Plan_ID,
            "plan_title": plan.Title if plan else "برنامه حذف‌شده",
            "is_completed": log.IsCompleted,
            "log_date": str(log.LogDate),
            "member_notes": log.MemberNotes,
            "created_at": str(log.CreatedAt) if log.CreatedAt else None
        })
    return {"logs": result}
# 👆👆👆 این بخش جدید است (API گزارش‌ها) 👆👆👆


@router.delete("/plans/{plan_id}")
def delete_training_plan(
    plan_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    plan = db.query(TrainingPlan).filter(TrainingPlan.Plan_ID == plan_id).first()
    if not plan:
        raise HTTPException(status_code=404, detail="برنامه پیدا نشد")

    db.query(Exercise).filter(Exercise.Plan_ID == plan_id).delete()
    db.delete(plan)
    db.commit()
    
    return {"message": "برنامه تمرینی با موفقیت حذف شد"}


@router.put("/plans/{plan_id}")
def update_training_plan(
    plan_id: int,
    data: TrainingPlanCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    plan = db.query(TrainingPlan).filter(TrainingPlan.Plan_ID == plan_id).first()
    if not plan:
        raise HTTPException(status_code=404, detail="برنامه پیدا نشد")

    plan.Title = data.title
    plan.Description = data.description
    plan.StartDate = data.start_date
    plan.EndDate = data.end_date

    db.query(Exercise).filter(Exercise.Plan_ID == plan_id).delete()
    
    for ex in data.exercises:
        new_ex = Exercise(
            Plan_ID=plan.Plan_ID,
            DayOfWeek=ex.day_of_week,
            ExerciseName=ex.exercise_name,
            Sets=ex.sets,
            Reps=ex.reps,
            Weight=ex.weight,
            RestTime=ex.rest_time,
            Notes=ex.notes
        )
        db.add(new_ex)

    db.commit()
    return {"message": "برنامه تمرینی با موفقیت ویرایش شد"}