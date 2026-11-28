import { useEffect, useState } from 'react';
import { Dumbbell, CheckCircle, Calendar, Clock, Apple, Flame, TrendingUp, Ruler, Weight, Star, MessageSquare, AlertCircle } from 'lucide-react';
import { LineChart, Line, XAxis, YAxis, CartesianGrid, Tooltip, ResponsiveContainer } from 'recharts';

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

export default function MemberPanel({ user, accessToken }) {
  const [trainingPlans, setTrainingPlans] = useState([]);
  const [nutritionPlans, setNutritionPlans] = useState([]);
  const [assessments, setAssessments] = useState([]);
  const [stats, setStats] = useState(null);
  const [complaints, setComplaints] = useState([]);
  
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  // فرم نظر و شکایت
  const [reviewForm, setReviewForm] = useState({ rating: 5, comment: "" });
  const [complaintForm, setComplaintForm] = useState({ subject: "", description: "", priority: "normal" });
  const [showReviewForm, setShowReviewForm] = useState(false);
  const [showComplaintForm, setShowComplaintForm] = useState(false);

  useEffect(() => {
    if (!user?.member_id) return;

    const fetchData = async () => {
      setLoading(true);
      try {
        const trainRes = await fetch(`${API_URL}/api/training/plans/member/${user.member_id}`, {
          headers: { Authorization: `Bearer ${accessToken}` }
        });
        const trainData = await trainRes.json();
        setTrainingPlans(trainData.plans || []);

        const nutRes = await fetch(`${API_URL}/api/nutrition/plans/member/${user.member_id}`, {
          headers: { Authorization: `Bearer ${accessToken}` }
        });
        const nutData = await nutRes.json();
        setNutritionPlans(nutData.plans || []);

        const bodyRes = await fetch(`${API_URL}/api/body-assessments/member/${user.member_id}`, {
          headers: { Authorization: `Bearer ${accessToken}` }
        });
        const bodyData = await bodyRes.json();
        setAssessments(bodyData.assessments || []);

        const statsRes = await fetch(`${API_URL}/api/gamification/member/${user.member_id}`, {
          headers: { Authorization: `Bearer ${accessToken}` }
        });
        const statsData = await statsRes.json();
        setStats(statsData);

        // دریافت شکایات
        const compRes = await fetch(`${API_URL}/api/reviews/my-complaints/${user.member_id}`, {
          headers: { Authorization: `Bearer ${accessToken}` }
        });
        const compData = await compRes.json();
        setComplaints(compData.complaints || []);

      } catch (err) {
        setError("خطا در دریافت اطلاعات. لطفاً دوباره تلاش کنید.");
      } finally {
        setLoading(false);
      }
    };

    fetchData();
  }, [user, accessToken]);

  async function markAsDone(planId) {
    setError("");
    setSuccess("");
    try {
      const res = await fetch(`${API_URL}/api/training/workout-log?member_id=${user.member_id}&plan_id=${planId}&is_completed=true`, {
        method: "POST",
        headers: { Authorization: `Bearer ${accessToken}` }
      });
      if (!res.ok) throw new Error("خطا در ثبت");
      setSuccess("تمرین با موفقیت ثبت شد. آفرین! 💪");
      setTimeout(() => setSuccess(""), 4000);

      const trainRes = await fetch(`${API_URL}/api/training/plans/member/${user.member_id}`, {
        headers: { Authorization: `Bearer ${accessToken}` }
      });
      const trainData = await trainRes.json();
      setTrainingPlans(trainData.plans || []);

      const statsRes = await fetch(`${API_URL}/api/gamification/member/${user.member_id}`, {
        headers: { Authorization: `Bearer ${accessToken}` }
      });
      const statsData = await statsRes.json();
      setStats(statsData);

    } catch {
      setError("ثبت انجام تمرین با خطا مواجه شد.");
    }
  }

  async function submitReview(e) {
    e.preventDefault();
    setError(""); setSuccess("");
    try {
      const res = await fetch(`${API_URL}/api/reviews/`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Authorization: `Bearer ${accessToken}` },
        body: JSON.stringify({
          member_id: user.member_id,
          trainer_id: null,
          rating: reviewForm.rating,
          comment: reviewForm.comment,
          review_type: "trainer"
        })
      });
      if (!res.ok) throw new Error("خطا در ثبت نظر");
      setSuccess("نظر شما با موفقیت ثبت شد. ممنون! 🙏");
      setShowReviewForm(false);
      setReviewForm({ rating: 5, comment: "" });
    } catch (err) {
      setError(err.message);
    }
  }

  async function submitComplaint(e) {
    e.preventDefault();
    setError(""); setSuccess("");
    try {
      const res = await fetch(`${API_URL}/api/reviews/complaints`, {
        method: "POST",
        headers: { "Content-Type": "application/json", Authorization: `Bearer ${accessToken}` },
        body: JSON.stringify({
          member_id: user.member_id,
          subject: complaintForm.subject,
          description: complaintForm.description,
          priority: complaintForm.priority
        })
      });
      if (!res.ok) throw new Error("خطا در ثبت شکایت");
      setSuccess("شکایت شما با موفقیت ثبت شد. به زودی بررسی می‌شود.");
      setShowComplaintForm(false);
      setComplaintForm({ subject: "", description: "", priority: "normal" });
      
      const compRes = await fetch(`${API_URL}/api/reviews/my-complaints/${user.member_id}`, {
        headers: { Authorization: `Bearer ${accessToken}` }
      });
      const compData = await compRes.json();
      setComplaints(compData.complaints || []);
    } catch (err) {
      setError(err.message);
    }
  }

  if (!user?.member_id) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', background: '#fff', borderRadius: '16px', margin: '20px' }}>
        <h2>پنل شاگرد</h2>
        <p style={{ color: '#ef4444' }}>حساب کاربری شما به هیچ عضوی در باشگاه متصل نیست. لطفاً با مدیر تماس بگیرید.</p>
      </div>
    );
  }

  const weightChartData = assessments
    .filter(a => a.weight !== null)
    .map(a => ({ date: a.assessment_date, weight: a.weight }))
    .reverse();

  return (
    <div style={{ padding: "20px", direction: "rtl", maxWidth: "1200px", margin: "0 auto" }}>
      <div style={{ background: "linear-gradient(120deg, #172b55, #2563eb)", color: "white", padding: "25px", borderRadius: "16px", marginBottom: "25px" }}>
        <h1 style={{ margin: 0, fontSize: "22px" }}>سلام {user.full_name} عزیز 👋</h1>
        <p style={{ margin: "10px 0 0", color: "#dbeafe" }}>برنامه تمرینی، غذایی و روند پیشرفت خودت رو اینجا ببین.</p>
      </div>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "12px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "12px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      {/* گیمیفیکیشن */}
      {stats && (
        <div style={{ display: "grid", gridTemplateColumns: "repeat(4, 1fr)", gap: "15px", marginBottom: "25px" }}>
          <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb", textAlign: "center" }}>
            <div style={{ fontSize: "30px", marginBottom: "8px" }}>{stats.badge.icon}</div>
            <strong style={{ display: "block", color: stats.badge.color, fontSize: "14px" }}>{stats.badge.name}</strong>
            <span style={{ fontSize: "11px", color: "#6b7280" }}>نشان فعلی</span>
          </div>
          <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb", textAlign: "center" }}>
            <div style={{ fontSize: "30px", marginBottom: "8px" }}>💪</div>
            <strong style={{ display: "block", color: "#2563eb", fontSize: "20px" }}>{stats.total_workouts}</strong>
            <span style={{ fontSize: "11px", color: "#6b7280" }}>تمرین انجام‌شده</span>
          </div>
          <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb", textAlign: "center" }}>
            <div style={{ fontSize: "30px", marginBottom: "8px" }}>⭐</div>
            <strong style={{ display: "block", color: "#d97706", fontSize: "20px" }}>{stats.points}</strong>
            <span style={{ fontSize: "11px", color: "#6b7280" }}>امتیاز</span>
          </div>
          <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb", textAlign: "center" }}>
            <div style={{ fontSize: "30px", marginBottom: "8px" }}>🔥</div>
            <strong style={{ display: "block", color: "#ef4444", fontSize: "20px" }}>{stats.streak}</strong>
            <span style={{ fontSize: "11px", color: "#6b7280" }}>روز پشت‌سرهم</span>
          </div>
        </div>
      )}

      {loading ? (
        <p style={{ textAlign: "center", padding: "40px" }}>در حال دریافت اطلاعات...</p>
      ) : (
        <>
          {/* تحلیل بدن */}
          <section style={{ marginBottom: "30px" }}>
            <h2 style={{ display: "flex", alignItems: "center", gap: "8px", fontSize: "20px", marginBottom: "15px" }}>
              <TrendingUp size={22} color="#8b5cf6" /> تحلیل بدن و پیشرفت
            </h2>
            {assessments.length === 0 ? (
              <div style={{ background: "#fff", padding: "30px", textAlign: "center", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                <Ruler size={40} color="#9ca3af" style={{ margin: "0 auto 15px" }} />
                <p style={{ color: "#6b7280" }}>هنوز ارزیابی بدنی برای شما ثبت نشده است. مربی شما می‌تواند این اطلاعات را ثبت کند.</p>
              </div>
            ) : (
              <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "20px" }}>
                <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                  <h3 style={{ fontSize: "16px", marginBottom: "15px", display: "flex", alignItems: "center", gap: "8px" }}>
                    <Weight size={18} color="#10b981" /> روند وزن (کیلوگرم)
                  </h3>
                  {weightChartData.length < 2 ? (
                    <p style={{ color: "#6b7280", fontSize: "13px", textAlign: "center", padding: "30px" }}>برای نمایش نمودار، حداقل به دو ارزیابی نیاز است.</p>
                  ) : (
                    <ResponsiveContainer width="100%" height={250}>
                      <LineChart data={weightChartData}>
                        <CartesianGrid strokeDasharray="3 3" stroke="#e5e7eb" />
                        <XAxis dataKey="date" tick={{ fontSize: 10 }} />
                        <YAxis tick={{ fontSize: 10 }} />
                        <Tooltip contentStyle={{ direction: 'rtl', fontFamily: 'Vazirmatn', fontSize: '12px' }} labelFormatter={(label) => `تاریخ: ${label}`} formatter={(value) => [`${value} کیلوگرم`, 'وزن']} />
                        <Line type="monotone" dataKey="weight" stroke="#10b981" strokeWidth={3} dot={{ r: 5 }} />
                      </LineChart>
                    </ResponsiveContainer>
                  )}
                </div>
                <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                  <h3 style={{ fontSize: "16px", marginBottom: "15px" }}>آخرین ارزیابی ({assessments[0].assessment_date})</h3>
                  <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "12px" }}>
                    {assessments[0].weight && <InfoItem label="وزن" value={`${assessments[0].weight} کیلو`} />}
                    {assessments[0].height && <InfoItem label="قد" value={`${assessments[0].height} سانتی`} />}
                    {assessments[0].body_fat && <InfoItem label="درصد چربی" value={`${assessments[0].body_fat}%`} />}
                    {assessments[0].waist && <InfoItem label="دور کمر" value={`${assessments[0].waist} سانتی`} />}
                  </div>
                </div>
              </div>
            )}
          </section>

          {/* برنامه‌ها */}
          <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "25px" }}>
            <div>
              <h2 style={{ display: "flex", alignItems: "center", gap: "8px", fontSize: "20px", marginBottom: "15px" }}>
                <Dumbbell size={22} color="#2563eb" /> برنامه‌های تمرینی
              </h2>
              {trainingPlans.length === 0 ? (
                <div style={{ background: "#fff", padding: "30px", textAlign: "center", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                  <Dumbbell size={40} color="#9ca3af" style={{ margin: "0 auto 15px" }} />
                  <p style={{ color: "#6b7280" }}>هنوز برنامه تمرینی برای شما ثبت نشده است.</p>
                </div>
              ) : (
                trainingPlans.map(plan => (
                  <div key={plan.plan_id} style={{ background: "#fff", borderRadius: "16px", border: "1px solid #e5e7eb", marginBottom: "20px", overflow: "hidden" }}>
                    <div style={{ background: plan.is_completed ? "#ecfdf5" : "#f9fafb", padding: "15px 20px", borderBottom: "1px solid #e5e7eb" }}>
                      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start" }}>
                        <div>
                          <h3 style={{ margin: "0 0 5px", fontSize: "16px", color: "#1f2937" }}>{plan.title}</h3>
                          <div style={{ display: "flex", gap: "15px", color: "#6b7280", fontSize: "12px" }}>
                            <span style={{ display: "flex", alignItems: "center", gap: "5px" }}><Calendar size={14} /> شروع: {plan.start_date}</span>
                            <span style={{ display: "flex", alignItems: "center", gap: "5px" }}><Clock size={14} /> {plan.exercises.length} حرکت</span>
                          </div>
                        </div>
                        {plan.is_completed && (
                          <span style={{ background: "#10b981", color: "white", padding: "4px 10px", borderRadius: "20px", fontSize: "11px", fontWeight: "bold", display: "flex", alignItems: "center", gap: "4px" }}>
                            <CheckCircle size={12} /> تکمیل شده
                          </span>
                        )}
                      </div>
                    </div>
                    <div style={{ padding: "20px" }}>
                      {plan.exercises.map(ex => (
                        <div key={ex.id} style={{ background: "#f3f4f6", padding: "10px 15px", borderRadius: "8px", marginBottom: "10px" }}>
                          <div style={{ fontSize: "11px", color: "#6b7280", marginBottom: "3px" }}>{ex.day}</div>
                          <strong style={{ display: "block", color: "#1f2937", marginBottom: "8px", fontSize: "14px" }}>{ex.name}</strong>
                          <div style={{ display: "flex", gap: "15px", fontSize: "12px", color: "#4b5563" }}>
                            {ex.sets && <span>ست: {ex.sets}</span>}
                            {ex.reps && <span>تکرار: {ex.reps}</span>}
                          </div>
                        </div>
                      ))}
                      <button 
                        onClick={() => markAsDone(plan.plan_id)} 
                        disabled={plan.is_completed}
                        style={{ marginTop: "15px", width: "100%", background: plan.is_completed ? "#d1d5db" : "#10b981", color: plan.is_completed ? "#6b7280" : "white", border: "none", padding: "10px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "8px", cursor: plan.is_completed ? "not-allowed" : "pointer", fontWeight: "bold" }}
                      >
                        <CheckCircle size={18} /> 
                        {plan.is_completed ? "انجام شد" : "انجام دادم"}
                      </button>
                    </div>
                  </div>
                ))
              )}
            </div>

            <div>
              <h2 style={{ display: "flex", alignItems: "center", gap: "8px", fontSize: "20px", marginBottom: "15px" }}>
                <Apple size={22} color="#10b981" /> برنامه‌های غذایی
              </h2>
              {nutritionPlans.length === 0 ? (
                <div style={{ background: "#fff", padding: "30px", textAlign: "center", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                  <Apple size={40} color="#9ca3af" style={{ margin: "0 auto 15px" }} />
                  <p style={{ color: "#6b7280" }}>هنوز برنامه غذایی برای شما ثبت نشده است.</p>
                </div>
              ) : (
                nutritionPlans.map(plan => (
                  <div key={plan.plan_id} style={{ background: "#fff", borderRadius: "16px", border: "1px solid #e5e7eb", marginBottom: "20px", overflow: "hidden" }}>
                    <div style={{ background: "#f9fafb", padding: "15px 20px", borderBottom: "1px solid #e5e7eb" }}>
                      <h3 style={{ margin: "0 0 5px", fontSize: "16px", color: "#1f2937" }}>{plan.title}</h3>
                      <div style={{ display: "flex", gap: "15px", color: "#6b7280", fontSize: "12px" }}>
                        <span style={{ display: "flex", alignItems: "center", gap: "5px" }}><Calendar size={14} /> شروع: {plan.start_date}</span>
                      </div>
                    </div>
                    <div style={{ padding: "20px" }}>
                      {plan.meals.map((meal, idx) => (
                        <div key={idx} style={{ background: "#f0fdf4", border: "1px solid #dcfce7", padding: "12px", borderRadius: "8px", marginBottom: "10px" }}>
                          <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "8px" }}>
                            <span style={{ background: "#10b981", color: "white", padding: "3px 10px", borderRadius: "12px", fontSize: "11px", fontWeight: "bold" }}>{meal.meal_name}</span>
                            {meal.calories && (
                              <span style={{ display: "flex", alignItems: "center", gap: "4px", fontSize: "12px", color: "#d97706", fontWeight: "bold" }}>
                                <Flame size={14} /> {meal.calories} کالری
                              </span>
                            )}
                          </div>
                          <strong style={{ display: "block", color: "#1f2937", marginBottom: "5px" }}>{meal.food_name}</strong>
                          <div style={{ fontSize: "12px", color: "#4b5563" }}>مقدار: {meal.amount}</div>
                        </div>
                      ))}
                    </div>
                  </div>
                ))
              )}
            </div>
          </div>

          {/* 👇 بخش نظرسنجی و شکایت 👇 */}
          <section style={{ marginTop: "30px" }}>
            <h2 style={{ display: "flex", alignItems: "center", gap: "8px", fontSize: "20px", marginBottom: "15px" }}>
              <MessageSquare size={22} color="#f59e0b" /> نظرسنجی و شکایت
            </h2>

            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "20px" }}>
              
              {/* نظر دادن به مربی */}
              <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                <h3 style={{ fontSize: "16px", marginBottom: "15px" }}>ثبت نظر برای مربی</h3>
                {!showReviewForm ? (
                  <button onClick={() => setShowReviewForm(true)} style={{ width: "100%", background: "#fef3c7", color: "#d97706", border: "none", padding: "10px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "8px", cursor: "pointer", fontWeight: "bold" }}>
                    <Star size={18} /> ثبت نظر
                  </button>
                ) : (
                  <form onSubmit={submitReview}>
                    <div style={{ marginBottom: "15px" }}>
                      <label style={{ fontSize: "13px", display: "block", marginBottom: "8px" }}>امتیاز شما</label>
                      <div style={{ display: "flex", gap: "5px", justifyContent: "center" }}>
                        {[1, 2, 3, 4, 5].map(star => (
                          <button
                            key={star}
                            type="button"
                            onClick={() => setReviewForm({ ...reviewForm, rating: star })}
                            style={{ background: "none", border: "none", fontSize: "28px", cursor: "pointer", padding: 0, color: star <= reviewForm.rating ? "#fbbf24" : "#e5e7eb" }}
                          >
                            ★
                          </button>
                        ))}
                      </div>
                    </div>
                    <div style={{ marginBottom: "15px" }}>
                      <label style={{ fontSize: "13px", display: "block", marginBottom: "5px" }}>نظر شما (اختیاری)</label>
                      <textarea
                        value={reviewForm.comment}
                        onChange={e => setReviewForm({ ...reviewForm, comment: e.target.value })}
                        rows={3}
                        style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", resize: "vertical" }}
                        placeholder="تجربه‌ات از مربی‌ات رو بنویس..."
                      />
                    </div>
                    <div style={{ display: "flex", gap: "10px" }}>
                      <button type="submit" style={{ flex: 1, background: "#d97706", color: "white", border: "none", padding: "10px", borderRadius: "8px", cursor: "pointer", fontWeight: "bold" }}>ثبت نظر</button>
                      <button type="button" onClick={() => setShowReviewForm(false)} style={{ flex: 1, background: "#f3f4f6", color: "#4b5563", border: "none", padding: "10px", borderRadius: "8px", cursor: "pointer" }}>انصراف</button>
                    </div>
                  </form>
                )}
              </div>

              {/* ثبت شکایت */}
              <div style={{ background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                <h3 style={{ fontSize: "16px", marginBottom: "15px" }}>ثبت شکایت</h3>
                {!showComplaintForm ? (
                  <button onClick={() => setShowComplaintForm(true)} style={{ width: "100%", background: "#fee2e2", color: "#b91c1c", border: "none", padding: "10px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "8px", cursor: "pointer", fontWeight: "bold" }}>
                    <AlertCircle size={18} /> ثبت شکایت
                  </button>
                ) : (
                  <form onSubmit={submitComplaint}>
                    <div style={{ marginBottom: "15px" }}>
                      <label style={{ fontSize: "13px", display: "block", marginBottom: "5px" }}>موضوع *</label>
                      <input
                        value={complaintForm.subject}
                        onChange={e => setComplaintForm({ ...complaintForm, subject: e.target.value })}
                        required
                        style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}
                        placeholder="موضوع شکایت"
                      />
                    </div>
                    <div style={{ marginBottom: "15px" }}>
                      <label style={{ fontSize: "13px", display: "block", marginBottom: "5px" }}>توضیحات</label>
                      <textarea
                        value={complaintForm.description}
                        onChange={e => setComplaintForm({ ...complaintForm, description: e.target.value })}
                        rows={3}
                        style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", resize: "vertical" }}
                        placeholder="جزئیات شکایت را بنویس..."
                      />
                    </div>
                    <div style={{ display: "flex", gap: "10px" }}>
                      <button type="submit" style={{ flex: 1, background: "#b91c1c", color: "white", border: "none", padding: "10px", borderRadius: "8px", cursor: "pointer", fontWeight: "bold" }}>ثبت شکایت</button>
                      <button type="button" onClick={() => setShowComplaintForm(false)} style={{ flex: 1, background: "#f3f4f6", color: "#4b5563", border: "none", padding: "10px", borderRadius: "8px", cursor: "pointer" }}>انصراف</button>
                    </div>
                  </form>
                )}
              </div>
            </div>

            {/* لیست شکایات */}
            {complaints.length > 0 && (
              <div style={{ marginTop: "20px", background: "#fff", padding: "20px", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
                <h3 style={{ fontSize: "16px", marginBottom: "15px" }}>شکایات قبلی شما</h3>
                {complaints.map(c => (
                  <div key={c.complaint_id} style={{ background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", borderLeft: `4px solid ${c.status === 'new' ? '#f59e0b' : c.status === 'in_progress' ? '#3b82f6' : '#10b981'}` }}>
                    <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "5px" }}>
                      <strong style={{ fontSize: "14px", color: "#1f2937" }}>{c.subject}</strong>
                      <span style={{
                        fontSize: "11px",
                        padding: "2px 8px",
                        borderRadius: "12px",
                        background: c.status === 'new' ? '#fef3c7' : c.status === 'in_progress' ? '#dbeafe' : '#d1fae5',
                        color: c.status === 'new' ? '#92400e' : c.status === 'in_progress' ? '#1e40af' : '#065f46'
                      }}>
                        {c.status === 'new' ? 'جدید' : c.status === 'in_progress' ? 'در حال بررسی' : 'حل شده'}
                      </span>
                    </div>
                    {c.description && <p style={{ fontSize: "12px", color: "#6b7280", margin: "5px 0" }}>{c.description}</p>}
                    {c.response && (
                      <div style={{ marginTop: "8px", padding: "8px", background: "#ecfdf5", borderRadius: "6px", fontSize: "12px", color: "#065f46" }}>
                        <strong>پاسخ مدیر: </strong>{c.response}
                      </div>
                    )}
                  </div>
                ))}
              </div>
            )}
          </section>
        </>
      )}
    </div>
  );
}

function InfoItem({ label, value }) {
  return (
    <div style={{ background: "#f9fafb", padding: "10px", borderRadius: "8px" }}>
      <div style={{ fontSize: "11px", color: "#6b7280", marginBottom: "4px" }}>{label}</div>
      <strong style={{ color: "#1f2937", fontSize: "14px" }}>{value}</strong>
    </div>
  );
}