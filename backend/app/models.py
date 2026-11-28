from sqlalchemy import (
    Column, Integer, String, Boolean, DateTime, Date, Time, 
    Numeric, Text, ForeignKey, text
)
from app.database import Base

# -------------------------
# کاربران
# -------------------------
class User(Base):
    __tablename__ = "users"
    User_ID = Column(Integer, primary_key=True, index=True)
    FullName = Column(String(100), nullable=False)
    Username = Column(String(50), nullable=False, unique=True)
    MobileNumber = Column(String(20), unique=True)
    Password = Column(String(255), nullable=False)
    Role = Column(String(20), nullable=False, server_default=text("'member'"))
    IsActive = Column(Boolean, nullable=False, server_default=text("1"))
    MustChangePassword = Column(Boolean, nullable=False, server_default=text("1"))
    CreatedAt = Column(DateTime)
    UpdatedAt = Column(DateTime)

# -------------------------
# اعضا
# -------------------------
class Member(Base):
    __tablename__ = "members"
    Member_ID = Column(Integer, primary_key=True, index=True)
    User_ID = Column(Integer, nullable=True, unique=True)
    Trainer_ID = Column(Integer, nullable=True)
    FirstName = Column(String(100), nullable=False)
    National_ID = Column(String(20), nullable=True, unique=True)
    PhoneNumber = Column(String(20), nullable=True)
    Gender = Column(String(10), nullable=True)
    DateOfBirth = Column(Date, nullable=True)
    RegistrationDate = Column(Date, nullable=True)
    StartDate = Column(Date, nullable=True)
    EndDate = Column(Date, nullable=True)

# -------------------------
# پلن‌های عضویت
# -------------------------
class MembershipPlan(Base):
    __tablename__ = "membership_plans"
    Plan_ID = Column(Integer, primary_key=True, index=True)
    PlanName = Column(String(100), nullable=False)
    MembershipType = Column(String(20), nullable=False)
    DurationDays = Column(Integer, nullable=False)
    Price = Column(Numeric(10, 2), nullable=False, server_default=text("0.00"))
    Description = Column(Text, nullable=True)
    IsActive = Column(Boolean, nullable=False, server_default=text("1"))
    CreatedAt = Column(DateTime)

# -------------------------
# اشتراک اعضا
# -------------------------
class MemberSubscription(Base):
    __tablename__ = "member_subscriptions"
    Subscription_ID = Column(Integer, primary_key=True, index=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID", onupdate="CASCADE"), nullable=False)
    Plan_ID = Column(Integer, ForeignKey("membership_plans.Plan_ID", onupdate="CASCADE"), nullable=False)
    StartDate = Column(Date, nullable=False)
    EndDate = Column(Date, nullable=False)
    Price = Column(Numeric(10, 2), nullable=False)
    Status = Column(String(20), nullable=False, server_default=text("'active'"))
    CreatedAt = Column(DateTime)
    CancelReason = Column(Text, nullable=True)
    CancelDate = Column(DateTime, nullable=True)

# -------------------------
# خرید خدمات اعضا
# -------------------------
class MemberServicePurchase(Base):
    __tablename__ = "member_service_purchases"
    Purchase_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=False)
    Service_ID = Column(Integer, nullable=False)
    PurchaseDate = Column(Date, nullable=False)
    Price = Column(Numeric(10, 2), nullable=False)
    Status = Column(String(20), nullable=False, server_default=text("'active'"))
    Description = Column(Text, nullable=True)
    CreatedAt = Column(DateTime, nullable=False, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# پرداخت‌های باشگاه
# -------------------------
class Payment(Base):
    __tablename__ = "payments"
    Payment_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Amount = Column(Numeric(10, 2), nullable=True)
    PaymentDate = Column(Date, nullable=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=True)
    PaymentMethod = Column(String(50), nullable=True, server_default=text("'cash'"))
    PaymentType = Column(String(50), nullable=True, server_default=text("'subscription'"))
    Subscription_ID = Column(Integer, ForeignKey("member_subscriptions.Subscription_ID"), nullable=True)
    ServicePurchase_ID = Column(Integer, ForeignKey("member_service_purchases.Purchase_ID"), nullable=True)
    Description = Column(String(255), nullable=True)

# -------------------------
# حضور و غیاب
# -------------------------
class Attendance(Base):
    __tablename__ = "attendance"
    Attendance_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=False)
    AttendanceDate = Column(Date, nullable=False)
    AttendanceTime = Column(Time, nullable=False)
    ActionType = Column(String(20), nullable=False)
    DeviceType = Column(String(50), nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# مربیان
# -------------------------
class Trainer(Base):
    __tablename__ = "trainers"
    Trainer_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    User_ID = Column(Integer, nullable=True)
    TrainerName = Column(String(100), nullable=False)
    PhoneNumber = Column(String(20), nullable=True)
    Specialty = Column(String(100), nullable=True)
    Salary = Column(Numeric(10, 2), nullable=True)
    TrainerType = Column(String(50), nullable=True)

# -------------------------
# کارکنان
# -------------------------
class Employee(Base):
    __tablename__ = "employees"
    Employee_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    FirstName = Column(String(100), nullable=False)
    LastName = Column(String(100), nullable=True)
    Position = Column(String(50), nullable=True)
    PhoneNumber = Column(String(20), nullable=True)
    IsActive = Column(Boolean, server_default=text("1"))
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# خدمات جانبی
# -------------------------
class AdditionalService(Base):
    __tablename__ = "additional_services"
    Service_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    ServiceName = Column(String(100), nullable=False)
    Price = Column(Numeric(10, 2), nullable=False, server_default=text("0.00"))
    Description = Column(Text, nullable=True)
    IsActive = Column(Boolean, server_default=text("1"))

# -------------------------
# برنامه تمرینی
# -------------------------
class TrainingPlan(Base):
    __tablename__ = "training_plans"
    Plan_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=False)
    Trainer_ID = Column(Integer, ForeignKey("trainers.Trainer_ID"), nullable=True)
    Title = Column(String(100), nullable=False)
    Description = Column(Text, nullable=True)
    StartDate = Column(Date, nullable=False)
    EndDate = Column(Date, nullable=True)
    Status = Column(String(20), nullable=False, server_default=text("'active'"))
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))
    UpdatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

class Exercise(Base):
    __tablename__ = "exercises"
    Exercise_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Plan_ID = Column(Integer, ForeignKey("training_plans.Plan_ID", ondelete="CASCADE"), nullable=False)
    DayOfWeek = Column(String(20), nullable=False)
    ExerciseName = Column(String(100), nullable=False)
    Sets = Column(Integer, nullable=True)
    Reps = Column(String(50), nullable=True)
    Weight = Column(String(50), nullable=True)
    RestTime = Column(String(50), nullable=True)
    Notes = Column(Text, nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# برنامه تغذیه
# -------------------------
class NutritionPlan(Base):
    __tablename__ = "nutrition_plans"
    Plan_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=False)
    Trainer_ID = Column(Integer, ForeignKey("trainers.Trainer_ID"), nullable=True)
    Title = Column(String(100), nullable=False)
    Description = Column(Text, nullable=True)
    StartDate = Column(Date, nullable=False)
    EndDate = Column(Date, nullable=True)
    Status = Column(String(20), nullable=False, server_default=text("'active'"))
    MealsJSON = Column(Text, nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))
    UpdatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# گزارش انجام تمرین
# -------------------------
class WorkoutLog(Base):
    __tablename__ = "workout_logs"
    Log_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID"), nullable=False)
    Plan_ID = Column(Integer, ForeignKey("training_plans.Plan_ID"), nullable=False)
    LogDate = Column(Date, nullable=False)
    IsCompleted = Column(Boolean, nullable=False, server_default=text("0"))
    MemberNotes = Column(Text, nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# ارزیابی بدن
# -------------------------
class BodyAssessment(Base):
    __tablename__ = "body_assessments"
    Assessment_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID", ondelete="CASCADE"), nullable=False)
    AssessmentDate = Column(Date, nullable=False)
    Weight = Column(Numeric(5, 2), nullable=True)
    Height = Column(Numeric(5, 2), nullable=True)
    BodyFat = Column(Numeric(5, 2), nullable=True)
    Chest = Column(Numeric(5, 2), nullable=True)
    Waist = Column(Numeric(5, 2), nullable=True)
    Hips = Column(Numeric(5, 2), nullable=True)
    Arm = Column(Numeric(5, 2), nullable=True)
    Thigh = Column(Numeric(5, 2), nullable=True)
    Notes = Column(Text, nullable=True)
    RecordedBy = Column(Integer, nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# نظرات و امتیازات
# -------------------------
class Review(Base):
    __tablename__ = "reviews"
    Review_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID", ondelete="CASCADE"), nullable=False)
    Trainer_ID = Column(Integer, ForeignKey("trainers.Trainer_ID", ondelete="SET NULL"), nullable=True)
    Rating = Column(Integer, nullable=False)
    Comment = Column(Text, nullable=True)
    ReviewType = Column(String(50), server_default=text("'trainer'"))
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))

# -------------------------
# شکایات
# -------------------------
class Complaint(Base):
    __tablename__ = "complaints"
    Complaint_ID = Column(Integer, primary_key=True, index=True, autoincrement=True)
    Member_ID = Column(Integer, ForeignKey("members.Member_ID", ondelete="CASCADE"), nullable=False)
    Subject = Column(String(200), nullable=False)
    Description = Column(Text, nullable=True)
    Priority = Column(String(20), server_default=text("'normal'"))
    Status = Column(String(20), server_default=text("'new'"))
    Response = Column(Text, nullable=True)
    CreatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP"))
    UpdatedAt = Column(DateTime, server_default=text("CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP"))