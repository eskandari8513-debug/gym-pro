import { useEffect, useState } from "react";
import { UsersRound, User, Dumbbell, Apple, Plus, Trash2, Save, X, ClipboardList, CheckCircle, Calendar, TrendingUp } from "lucide-react";
import DatePicker from "react-multi-date-picker";
import DateObject from "react-date-object";
import persian from "react-date-object/calendars/persian";
import persian_fa from "react-date-object/locales/persian_fa";
import gregorian from "react-date-object/calendars/gregorian";
import gregorian_en from "react-date-object/locales/gregorian_en";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";
const daysOfWeek = ["شنبه", "یکشنبه", "دوشنبه", "سه‌شنبه", "چهارشنبه", "پنجشنبه", "جمعه"];

// --- توابع کمکی تاریخ ---
function normalizeGregorianDate(value) {
  if (!value) return null;
  const raw = String(value).trim().slice(0, 10);
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw);
  if (!match) return null;
  return raw;
}

function toGregorianDate(value) {
  if (!value) return null;
  try {
    const isoDate = value.convert(gregorian, gregorian_en).format("YYYY-MM-DD");
    return normalizeGregorianDate(isoDate);
  } catch {
    return null;
  }
}

function PersianDateInput({ value, onChange, placeholder }) {
  const isoDate = normalizeGregorianDate(value);
  let selectedDate = null;
  if (isoDate) {
    try {
      selectedDate = new DateObject({
        date: isoDate,
        calendar: gregorian,
        locale: gregorian_en,
      }).convert(persian, persian_fa);
    } catch {
      selectedDate = null;
    }
  }
  return (
    <DatePicker
      value={selectedDate}
      onChange={(date) => onChange(date ? toGregorianDate(date) : "")}
      calendar={persian}
      locale={persian_fa}
      calendarPosition="bottom-right"
      format="YYYY/MM/DD"
      placeholder={placeholder || "انتخاب تاریخ"}
      editable={false}
      inputClass="persian-date-input"
    />
  );
}

export default function TrainerPanel({ user, accessToken }) {
  const [members, setMembers] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [modalType, setModalType] = useState(null); // 'training', 'nutrition', 'reports', 'body'
  const [selectedMember, setSelectedMember] = useState(null);
  const [reports, setReports] = useState([]);
  const [reportsLoading, setReportsLoading] = useState(false);

  const [trainingForm, setTrainingForm] = useState({
    title: "", description: "", start_date: new Date().toISOString().slice(0, 10), exercises: []
  });

  const [nutritionForm, setNutritionForm] = useState({
    title: "", description: "", start_date: new Date().toISOString().slice(0, 10), meals: []
  });

  const [bodyForm, setBodyForm] = useState({
    assessment_date: new Date().toISOString().slice(0, 10),
    weight: "", height: "", body_fat: "", chest: "", waist: "", hips: "", arm: "", thigh: "", notes: ""
  });

  useEffect(() => {
    if (!user?.trainer_id) return;
    fetch(`${API_URL}/api/trainers/${user.trainer_id}/members`, {
      headers: { Authorization: `Bearer ${accessToken}` }
    })
      .then(res => res.json())
      .then(data => setMembers(data.members || []))
      .catch(() => setError("خطا در دریافت شاگردان"))
      .finally(() => setLoading(false));
  }, [user, accessToken]);

  async function request(path, options = {}) {
    const res = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: {
        "Content-Type": "application/json",
        Authorization: `Bearer ${accessToken}`,
        ...options.headers,
      },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.detail || "خطا در ارتباط با سرور");
    return data;
  }

  async function openReportsModal(member) {
    setSelectedMember(member);
    setModalType("reports");
    setReportsLoading(true);
    setReports([]);
    try {
      const data = await request(`/api/training/workout-logs/member/${member.Member_ID}`);
      setReports(data.logs || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setReportsLoading(false);
    }
  }

  function openTrainingModal(member) {
    setSelectedMember(member);
    setTrainingForm({ title: "", description: "", start_date: new Date().toISOString().slice(0, 10), exercises: [] });
    setModalType("training");
  }

  function addExercise() {
    setTrainingForm(prev => ({
      ...prev,
      exercises: [...prev.exercises, { day_of_week: "شنبه", exercise_name: "", sets: "", reps: "" }]
    }));
  }

  function updateExercise(index, field, value) {
    setTrainingForm(prev => {
      const newEx = [...prev.exercises];
      newEx[index] = { ...newEx[index], [field]: value };
      return { ...prev, exercises: newEx };
    });
  }

  function removeExercise(index) {
    setTrainingForm(prev => ({ ...prev, exercises: prev.exercises.filter((_, i) => i !== index) }));
  }

  async function saveTraining(e) {
    e.preventDefault();
    if (!trainingForm.title.trim()) return setError("عنوان برنامه الزامی است.");
    setLoading(true);
    setError("");
    try {
      await request("/api/training/plans", {
        method: "POST",
        body: JSON.stringify({
          member_id: selectedMember.Member_ID,
          title: trainingForm.title,
          description: trainingForm.description,
          start_date: trainingForm.start_date,
          exercises: trainingForm.exercises.map(ex => ({ ...ex, sets: ex.sets ? Number(ex.sets) : null }))
        })
      });
      setSuccess("برنامه تمرینی با موفقیت ثبت شد.");
      setModalType(null);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  function openNutritionModal(member) {
    setSelectedMember(member);
    setNutritionForm({ title: "", description: "", start_date: new Date().toISOString().slice(0, 10), meals: [] });
    setModalType("nutrition");
  }

  function addMeal() {
    setNutritionForm(prev => ({
      ...prev,
      meals: [...prev.meals, { meal_name: "صبحانه", food_name: "", amount: "", calories: "", protein: "" }]
    }));
  }

  function updateMeal(index, field, value) {
    setNutritionForm(prev => {
      const newMeals = [...prev.meals];
      newMeals[index] = { ...newMeals[index], [field]: value };
      return { ...prev, meals: newMeals };
    });
  }

  function removeMeal(index) {
    setNutritionForm(prev => ({ ...prev, meals: prev.meals.filter((_, i) => i !== index) }));
  }

  async function saveNutrition(e) {
    e.preventDefault();
    if (!nutritionForm.title.trim()) return setError("عنوان برنامه الزامی است.");
    setLoading(true);
    setError("");
    try {
      await request("/api/nutrition/plans", {
        method: "POST",
        body: JSON.stringify({
          member_id: selectedMember.Member_ID,
          title: nutritionForm.title,
          description: nutritionForm.description,
          start_date: nutritionForm.start_date,
          meals: nutritionForm.meals.map(m => ({
            ...m,
            calories: m.calories ? Number(m.calories) : null,
            protein: m.protein ? Number(m.protein) : null
          }))
        })
      });
      setSuccess("برنامه غذایی با موفقیت ثبت شد.");
      setModalType(null);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  // --- ارزیابی بدن ---
  function openBodyModal(member) {
    setSelectedMember(member);
    setBodyForm({
      assessment_date: new Date().toISOString().slice(0, 10),
      weight: "", height: "", body_fat: "", chest: "", waist: "", hips: "", arm: "", thigh: "", notes: ""
    });
    setModalType("body");
  }

  function updateBodyField(field, value) {
    setBodyForm(prev => ({ ...prev, [field]: value }));
  }

  async function saveBodyAssessment(e) {
    e.preventDefault();
    if (!selectedMember) return;
    setLoading(true);
    setError("");
    try {
      await request("/api/body-assessments/", {
        method: "POST",
        body: JSON.stringify({
          member_id: selectedMember.Member_ID,
          assessment_date: bodyForm.assessment_date,
          weight: bodyForm.weight ? Number(bodyForm.weight) : null,
          height: bodyForm.height ? Number(bodyForm.height) : null,
          body_fat: bodyForm.body_fat ? Number(bodyForm.body_fat) : null,
          chest: bodyForm.chest ? Number(bodyForm.chest) : null,
          waist: bodyForm.waist ? Number(bodyForm.waist) : null,
          hips: bodyForm.hips ? Number(bodyForm.hips) : null,
          arm: bodyForm.arm ? Number(bodyForm.arm) : null,
          thigh: bodyForm.thigh ? Number(bodyForm.thigh) : null,
          notes: bodyForm.notes || null
        })
      });
      setSuccess("ارزیابی بدن با موفقیت ثبت شد.");
      setModalType(null);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  if (!user?.trainer_id) {
    return (
      <div style={{ padding: '40px', textAlign: 'center', background: '#fff', borderRadius: '16px', margin: '20px' }}>
        <h2>پنل مربی</h2>
        <p style={{ color: '#ef4444' }}>حساب کاربری شما به هیچ مربی‌ای متصل نیست. لطفاً با مدیر تماس بگیرید.</p>
      </div>
    );
  }

  return (
    <div style={{ padding: "20px", direction: "rtl", maxWidth: "1100px", margin: "0 auto" }}>
      <div style={{ background: "linear-gradient(120deg, #172b55, #10b981)", color: "white", padding: "25px", borderRadius: "16px", marginBottom: "25px" }}>
        <h1 style={{ margin: 0, fontSize: "22px" }}>سلام مربی {user.full_name} عزیز 👋</h1>
        <p style={{ margin: "10px 0 0", color: "#d1fae5" }}>شاگردان اختصاصی خودت را اینجا ببین و برایشان برنامه تمرینی و غذایی ثبت کن.</p>
      </div>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "12px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "12px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      {loading && !members.length ? <p>در حال دریافت اطلاعات...</p> : members.length === 0 ? (
        <div style={{ background: "#fff", padding: "40px", textAlign: "center", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
          <UsersRound size={40} color="#9ca3af" style={{ margin: "0 auto 15px" }} />
          <h3 style={{ color: "#4b5563" }}>هنوز شاگردی به شما اختصاص داده نشده است.</h3>
        </div>
      ) : (
        <div>
          <h2 style={{ display: "flex", alignItems: "center", gap: "8px", fontSize: "20px", marginBottom: "15px" }}>
            <UsersRound size={22} color="#2563eb" /> شاگردان شما ({members.length} نفر)
          </h2>
          <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fill, minmax(340px, 1fr))", gap: "20px" }}>
            {members.map(m => (
              <div key={m.Member_ID} style={{ background: "#fff", borderRadius: "16px", border: "1px solid #e5e7eb", padding: "20px", display: "flex", flexDirection: "column" }}>
                <div style={{ display: "flex", alignItems: "center", gap: "12px", marginBottom: "15px" }}>
                  <div style={{ width: "45px", height: "45px", background: "#eff6ff", color: "#2563eb", borderRadius: "12px", display: "flex", alignItems: "center", justifyContent: "center" }}>
                    <User size={22} />
                  </div>
                  <div>
                    <strong style={{ display: "block", color: "#1f2937", fontSize: "16px" }}>{m.FirstName}</strong>
                    <span style={{ fontSize: "12px", color: "#6b7280" }}>{m.PhoneNumber || 'بدون شماره'}</span>
                  </div>
                </div>
                <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "8px", borderTop: "1px solid #f3f4f6", paddingTop: "15px", marginTop: "auto" }}>
                  <div onClick={() => openTrainingModal(m)} style={{ flex: 1, background: "#eff6ff", color: "#2563eb", padding: "10px 5px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "5px", cursor: "pointer", fontSize: "13px", userSelect: "none" }}>
                    <Dumbbell size={16} /> تمرین
                  </div>
                  <div onClick={() => openNutritionModal(m)} style={{ flex: 1, background: "#ecfdf5", color: "#10b981", padding: "10px 5px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "5px", cursor: "pointer", fontSize: "13px", userSelect: "none" }}>
                    <Apple size={16} /> تغذیه
                  </div>
                  <div onClick={() => openReportsModal(m)} style={{ flex: 1, background: "#fef3c7", color: "#d97706", padding: "10px 5px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "5px", cursor: "pointer", fontSize: "13px", userSelect: "none" }}>
                    <ClipboardList size={16} /> گزارش
                  </div>
                  <div onClick={() => openBodyModal(m)} style={{ flex: 1, background: "#f3e8ff", color: "#8b5cf6", padding: "10px 5px", borderRadius: "8px", display: "flex", alignItems: "center", justifyContent: "center", gap: "5px", cursor: "pointer", fontSize: "13px", userSelect: "none" }}>
                    <TrendingUp size={16} /> ارزیابی
                  </div>
                </div>
              </div>
            ))}
          </div>
        </div>
      )}

      {/* مودال گزارش‌ها */}
      {modalType === "reports" && selectedMember && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setModalType(null) }}>
          <section className="member-modal" style={{ maxWidth: "700px" }}>
            <div className="modal-header">
              <div>
                <h2>گزارش انجام تمرین‌های {selectedMember.FirstName}</h2>
                <p>تاریخچه گزارش‌های ثبت‌شده توسط شاگرد</p>
              </div>
              <button type="button" className="icon-button" onClick={() => setModalType(null)}><X size={20} /></button>
            </div>

            {reportsLoading ? (
              <p>در حال دریافت گزارش‌ها...</p>
            ) : reports.length === 0 ? (
              <div style={{ textAlign: "center", padding: "30px", color: "#6b7280" }}>
                <ClipboardList size={40} style={{ margin: "0 auto 15px" }} color="#9ca3af" />
                <p>هنوز گزارشی برای این شاگرد ثبت نشده است.</p>
              </div>
            ) : (
              <div style={{ maxHeight: "500px", overflowY: "auto" }}>
                {reports.map(r => (
                  <div key={r.log_id} style={{ background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                    <div>
                      <strong style={{ display: "block", color: "#1f2937" }}>{r.plan_title}</strong>
                      <div style={{ fontSize: "12px", color: "#6b7280", marginTop: "4px", display: "flex", gap: "15px" }}>
                        <span><Calendar size={12} style={{ display: "inline", marginLeft: "4px" }} /> {r.log_date}</span>
                        {r.member_notes && <span>یادداشت: {r.member_notes}</span>}
                      </div>
                    </div>
                    <span style={{ background: "#10b981", color: "white", padding: "4px 10px", borderRadius: "20px", fontSize: "11px", fontWeight: "bold", display: "flex", alignItems: "center", gap: "4px" }}>
                      <CheckCircle size={12} /> انجام شد
                    </span>
                  </div>
                ))}
              </div>
            )}
          </section>
        </div>
      )}

      {/* مودال ثبت تمرین */}
      {modalType === "training" && selectedMember && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setModalType(null) }}>
          <section className="member-modal">
            <div className="modal-header">
              <div>
                <h2>ثبت برنامه تمرینی برای {selectedMember.FirstName}</h2>
                <p>برنامه تمرینی جدید بسازید.</p>
              </div>
              <button type="button" className="icon-button" onClick={() => setModalType(null)}><X size={20} /></button>
            </div>
            <form onSubmit={saveTraining}>
              <div className="form-grid">
                <div className="form-field">
                  <label>عنوان برنامه</label>
                  <input value={trainingForm.title} onChange={e => setTrainingForm({ ...trainingForm, title: e.target.value })} required />
                </div>
                <div className="form-field">
                  <label>تاریخ شروع</label>
                  <PersianDateInput value={trainingForm.start_date} onChange={v => setTrainingForm({ ...trainingForm, start_date: v || '' })} />
                </div>
              </div>
              <div className="form-field">
                <label>توضیحات</label>
                <textarea value={trainingForm.description} onChange={e => setTrainingForm({ ...trainingForm, description: e.target.value })} rows={2} style={{ width: '100%', padding: '10px', borderRadius: '8px', border: '1px solid #d1d5db' }} />
              </div>
              
              <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", margin: "20px 0 10px" }}>
                <h4 style={{ margin: 0 }}>حرکات</h4>
                <button type="button" onClick={addExercise} style={{ background: "#eff6ff", color: "#2563eb", border: "none", padding: "6px 12px", borderRadius: "8px", cursor: "pointer" }}>+ افزودن حرکت</button>
              </div>

              {trainingForm.exercises.map((ex, idx) => (
                <div key={idx} style={{ display: "grid", gridTemplateColumns: "1fr 1fr 1fr 1fr 40px", gap: "10px", marginBottom: "10px" }}>
                  <select value={ex.day_of_week} onChange={e => updateExercise(idx, "day_of_week", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }}>
                    {daysOfWeek.map(d => <option key={d} value={d}>{d}</option>)}
                  </select>
                  <input placeholder="نام حرکت" value={ex.exercise_name} onChange={e => updateExercise(idx, "exercise_name", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <input placeholder="ست" type="number" value={ex.sets} onChange={e => updateExercise(idx, "sets", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <input placeholder="تکرار" value={ex.reps} onChange={e => updateExercise(idx, "reps", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <button type="button" onClick={() => removeExercise(idx)} style={{ background: "#fee2e2", color: "#b91c1c", border: "none", borderRadius: "6px", cursor: "pointer" }}><Trash2 size={16} /></button>
                </div>
              ))}

              <div className="modal-actions">
                <button type="button" className="secondary" onClick={() => setModalType(null)}>انصراف</button>
                <button type="submit" disabled={loading}><Save size={16} /> ذخیره برنامه</button>
              </div>
            </form>
          </section>
        </div>
      )}

      {/* مودال ثبت تغذیه */}
      {modalType === "nutrition" && selectedMember && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setModalType(null) }}>
          <section className="member-modal">
            <div className="modal-header">
              <div>
                <h2>ثبت برنامه غذایی برای {selectedMember.FirstName}</h2>
                <p>برنامه غذایی جدید بسازید.</p>
              </div>
              <button type="button" className="icon-button" onClick={() => setModalType(null)}><X size={20} /></button>
            </div>
            <form onSubmit={saveNutrition}>
              <div className="form-grid">
                <div className="form-field">
                  <label>عنوان برنامه</label>
                  <input value={nutritionForm.title} onChange={e => setNutritionForm({ ...nutritionForm, title: e.target.value })} required />
                </div>
                <div className="form-field">
                  <label>تاریخ شروع</label>
                  <PersianDateInput value={nutritionForm.start_date} onChange={v => setNutritionForm({ ...nutritionForm, start_date: v || '' })} />
                </div>
              </div>
              <div className="form-field">
                <label>توضیحات</label>
                <textarea value={nutritionForm.description} onChange={e => setNutritionForm({ ...nutritionForm, description: e.target.value })} rows={2} style={{ width: '100%', padding: '10px', borderRadius: '8px', border: '1px solid #d1d5db' }} />
              </div>
              
              <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", margin: "20px 0 10px" }}>
                <h4 style={{ margin: 0 }}>وعده‌های غذایی</h4>
                <button type="button" onClick={addMeal} style={{ background: "#ecfdf5", color: "#10b981", border: "none", padding: "6px 12px", borderRadius: "8px", cursor: "pointer" }}>+ افزودن وعده</button>
              </div>

              {nutritionForm.meals.map((m, idx) => (
                <div key={idx} style={{ display: "grid", gridTemplateColumns: "1.5fr 2fr 1fr 1fr 1fr 40px", gap: "10px", marginBottom: "10px" }}>
                  <select value={m.meal_name} onChange={e => updateMeal(idx, "meal_name", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }}>
                    <option value="صبحانه">صبحانه</option>
                    <option value="میان‌وعده صبح">میان‌وعده صبح</option>
                    <option value="ناهار">ناهار</option>
                    <option value="میان‌وعده عصر">میان‌وعده عصر</option>
                    <option value="شام">شام</option>
                  </select>
                  <input placeholder="نام غذا" value={m.food_name} onChange={e => updateMeal(idx, "food_name", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <input placeholder="مقدار" value={m.amount} onChange={e => updateMeal(idx, "amount", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <input placeholder="کالری" type="number" value={m.calories} onChange={e => updateMeal(idx, "calories", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <input placeholder="پروتئین" type="number" value={m.protein} onChange={e => updateMeal(idx, "protein", e.target.value)} style={{ padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  <button type="button" onClick={() => removeMeal(idx)} style={{ background: "#fee2e2", color: "#b91c1c", border: "none", borderRadius: "6px", cursor: "pointer" }}><Trash2 size={16} /></button>
                </div>
              ))}

              <div className="modal-actions">
                <button type="button" className="secondary" onClick={() => setModalType(null)}>انصراف</button>
                <button type="submit" disabled={loading}><Save size={16} /> ذخیره برنامه</button>
              </div>
            </form>
          </section>
        </div>
      )}

      {/* مودال ارزیابی بدن */}
      {modalType === "body" && selectedMember && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setModalType(null) }}>
          <section className="member-modal" style={{ maxWidth: "650px" }}>
            <div className="modal-header">
              <div>
                <h2>ثبت ارزیابی بدن برای {selectedMember.FirstName}</h2>
                <p>اطلاعات بدنی شاگرد را وارد کنید.</p>
              </div>
              <button type="button" className="icon-button" onClick={() => setModalType(null)}><X size={20} /></button>
            </div>
            <form onSubmit={saveBodyAssessment}>
              <div className="form-grid">
                <div className="form-field">
                  <label>تاریخ ارزیابی</label>
                  <PersianDateInput value={bodyForm.assessment_date} onChange={v => updateBodyField("assessment_date", v || '')} />
                </div>
                <div className="form-field">
                  <label>وزن (کیلوگرم)</label>
                  <input type="number" step="0.1" value={bodyForm.weight} onChange={e => updateBodyField("weight", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>قد (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.height} onChange={e => updateBodyField("height", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>درصد چربی (%)</label>
                  <input type="number" step="0.1" value={bodyForm.body_fat} onChange={e => updateBodyField("body_fat", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>دور سینه (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.chest} onChange={e => updateBodyField("chest", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>دور کمر (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.waist} onChange={e => updateBodyField("waist", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>دور باسن (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.hips} onChange={e => updateBodyField("hips", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>دور بازو (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.arm} onChange={e => updateBodyField("arm", e.target.value)} />
                </div>
                <div className="form-field">
                  <label>دور ران (سانتی‌متر)</label>
                  <input type="number" step="0.1" value={bodyForm.thigh} onChange={e => updateBodyField("thigh", e.target.value)} />
                </div>
              </div>
              <div className="form-field" style={{ marginTop: "15px" }}>
                <label>یادداشت</label>
                <textarea value={bodyForm.notes} onChange={e => updateBodyField("notes", e.target.value)} rows={2} style={{ width: '100%', padding: '10px', borderRadius: '8px', border: '1px solid #d1d5db' }} />
              </div>

              <div className="modal-actions">
                <button type="button" className="secondary" onClick={() => setModalType(null)}>انصراف</button>
                <button type="submit" disabled={loading}><Save size={16} /> ثبت ارزیابی</button>
              </div>
            </form>
          </section>
        </div>
      )}
    </div>
  );
}