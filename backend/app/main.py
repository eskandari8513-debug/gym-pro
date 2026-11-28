from fastapi import FastAPI
from fastapi.middleware.cors import CORSMiddleware

from app.core.config import FRONTEND_ORIGIN
from app.routers import auth, admin, members
from app.routers import subscriptions, payments, attendance
from app.routers import training, nutrition, trainers, body_assessments, gamification, alerts, reviews, messages


app = FastAPI(
    title="Gym Pro API",
    description="API سامانه مدیریت باشگاه Gym Pro",
    version="1.2.0",
)


app.add_middleware(
    CORSMiddleware,
    allow_origins=["*"],
    allow_credentials=True,
    allow_methods=["*"],
    allow_headers=["*"],
)


# -------------------------
# ثبت مسیرهای API
# -------------------------

app.include_router(auth.router)
app.include_router(admin.router)
app.include_router(members.router)
app.include_router(subscriptions.router)
app.include_router(payments.router)
app.include_router(attendance.router)
app.include_router(training.router)
app.include_router(nutrition.router)
app.include_router(trainers.router)
app.include_router(body_assessments.router)
app.include_router(gamification.router)
app.include_router(alerts.router)
app.include_router(reviews.router)
app.include_router(messages.router)


@app.get("/")
def root():
    return {"message": "Gym Pro API is running"}


@app.get("/health")
def health():
    return {"status": "ok"}