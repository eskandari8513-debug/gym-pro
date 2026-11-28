from fastapi import APIRouter, Depends, HTTPException
from sqlalchemy.orm import Session
from datetime import date
from typing import List, Optional
from pydantic import BaseModel
import json

from app.database import get_db
from app.models import User, Member, NutritionPlan
from app.security import require_roles

router = APIRouter(prefix="/api/nutrition", tags=["برنامه غذایی"])

# -------------------------
# اسکیماها
# -------------------------
class MealItem(BaseModel):
    meal_name: str
    food_name: str
    amount: str
    calories: Optional[int] = None
    protein: Optional[float] = None
    carbs: Optional[float] = None
    fat: Optional[float] = None

class NutritionPlanCreate(BaseModel):
    member_id: int
    title: str
    description: Optional[str] = None
    start_date: date
    end_date: Optional[date] = None
    meals: List[MealItem] = []

# -------------------------
# API ها
# -------------------------

@router.post("/plans")
def create_nutrition_plan(
    data: NutritionPlanCreate,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    member = db.query(Member).filter(Member.Member_ID == data.member_id).first()
    if not member:
        raise HTTPException(status_code=404, detail="عضو پیدا نشد")

    meals_json = json.dumps([meal.dict() for meal in data.meals], ensure_ascii=False)

    new_plan = NutritionPlan(
        Member_ID=data.member_id,
        Title=data.title,
        Description=data.description,
        StartDate=data.start_date,
        EndDate=data.end_date,
        Status="active",
        MealsJSON=meals_json
    )
    db.add(new_plan)
    db.commit()
    db.refresh(new_plan)
    return {"message": "برنامه غذایی با موفقیت ثبت شد", "plan_id": new_plan.Plan_ID}

@router.get("/plans/member/{member_id}")
def get_member_nutrition_plans(
    member_id: int,
    db: Session = Depends(get_db),
    user: User = Depends(require_roles("admin", "trainer", "member"))
):
    plans = db.query(NutritionPlan).filter(NutritionPlan.Member_ID == member_id).all()
    result = []
    for plan in plans:
        meals = []
        if plan.MealsJSON:
            try:
                meals = json.loads(plan.MealsJSON)
            except:
                meals = []
                
        result.append({
            "plan_id": plan.Plan_ID,
            "title": plan.Title,
            "description": plan.Description,
            "start_date": plan.StartDate,
            "end_date": plan.EndDate,
            "status": plan.Status,
            "meals": meals
        })
    return {"plans": result}

@router.delete("/plans/{plan_id}")
def delete_nutrition_plan(
    plan_id: int,
    db: Session = Depends(get_db),
    admin: User = Depends(require_roles("admin", "trainer"))
):
    plan = db.query(NutritionPlan).filter(NutritionPlan.Plan_ID == plan_id).first()
    if not plan:
        raise HTTPException(status_code=404, detail="برنامه پیدا نشد")
    db.delete(plan)
    db.commit()
    return {"message": "برنامه غذایی حذف شد"}