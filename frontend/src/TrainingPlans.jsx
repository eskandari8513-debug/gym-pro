import { useEffect, useState } from "react";
import { Plus, Trash2, Save, Dumbbell, Pencil, X } from "lucide-react";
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

// --- کامپوننت اصلی ---
export default function TrainingPlans({ accessToken }) {
  const [members, setMembers] = useState([]);
  const [plans, setPlans] = useState([]);
  const [selectedMember, setSelectedMember] = useState("");
  
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [editingPlanId, setEditingPlanId] = useState(null);

  const [form, setForm] = useState({
    title: "",
    description: "",
    start_date: new Date().toISOString().slice(0, 10),
    exercises: [],
  });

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

  useEffect(() => {
    if (!accessToken) return;
    request("/api/members/?limit=100")
      .then((data) => setMembers(data.members || []))
      .catch((err) => setError(err.message));
  }, [accessToken]);

  useEffect(() => {
    if (!selectedMember || !accessToken) {
      setPlans([]);
      return;
    }
    setLoading(true);
    request(`/api/training/plans/member/${selectedMember}`)
      .then((data) => setPlans(data.plans || []))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, [selectedMember, accessToken]);

  function addExercise() {
    setForm((prev) => ({
      ...prev,
      exercises: [
        ...prev.exercises,
        { day_of_week: "شنبه", exercise_name: "", sets: "", reps: "", weight: "", rest_time: "", notes: "" },
      ],
    }));
  }

  function updateExercise(index, field, value) {
    setForm((prev) => {
      const newExercises = [...prev.exercises];
      newExercises[index] = { ...newExercises[index], [field]: value };
      return { ...prev, exercises: newExercises };
    });
  }

  function removeExercise(index) {
    setForm((prev) => ({
      ...prev,
      exercises: prev.exercises.filter((_, i) => i !== index),
    }));
  }

  function editPlan(plan) {
    setEditingPlanId(plan.plan_id);
    setForm({
      title: plan.title,
      description: plan.description || "",
      start_date: plan.start_date,
      exercises: plan.exercises.map((ex) => ({
        day_of_week: ex.day,
        exercise_name: ex.name,
        sets: ex.sets || "",
        reps: ex.reps || "",
        weight: ex.weight || "",
        rest_time: ex.rest || "",
        notes: ex.notes || "",
      })),
    });
    window.scrollTo({ top: 0, behavior: 'smooth' });
  }

  function cancelEdit() {
    setEditingPlanId(null);
    setForm({ title: "", description: "", start_date: new Date().toISOString().slice(0, 10), exercises: [] });
  }

  async function deletePlan(planId) {
    if (!window.confirm("آیا از حذف این برنامه تمرینی مطمئن هستید؟")) return;
    
    try {
      await request(`/api/training/plans/${planId}`, { method: "DELETE" });
      setSuccess("برنامه تمرینی حذف شد.");
      const data = await request(`/api/training/plans/member/${selectedMember}`);
      setPlans(data.plans || []);
    } catch (err) {
      setError(err.message);
    }
  }

  async function savePlan(e) {
    e.preventDefault();
    if (!selectedMember) return setError("لطفاً ابتدا یک عضو انتخاب کنید.");
    if (!form.title.trim()) return setError("عنوان برنامه الزامی است.");

    setSaving(true);
    setError("");
    setSuccess("");

    try {
      const method = editingPlanId ? "PUT" : "POST";
      const url = editingPlanId 
        ? `/api/training/plans/${editingPlanId}` 
        : "/api/training/plans";

      await request(url, {
        method,
        body: JSON.stringify({
          member_id: Number(selectedMember),
          title: form.title,
          description: form.description,
          start_date: form.start_date,
          exercises: form.exercises.map((ex) => ({
            ...ex,
            sets: ex.sets ? Number(ex.sets) : null,
          })),
        }),
      });
      
      setSuccess(editingPlanId ? "برنامه تمرینی ویرایش شد." : "برنامه تمرینی با موفقیت ثبت شد.");
      cancelEdit();
      
      const data = await request(`/api/training/plans/member/${selectedMember}`);
      setPlans(data.plans || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  }

  return (
    <div style={{ padding: "20px", direction: "rtl" }}>
      <h2 style={{ display: "flex", alignItems: "center", gap: "10px" }}>
        <Dumbbell size={24} color="#2563eb" />
        مدیریت برنامه‌های تمرینی
      </h2>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      <div style={{ display: "grid", gridTemplateColumns: "1fr 2fr", gap: "20px" }}>
        
        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <label style={{ fontWeight: "bold", display: "block", marginBottom: "10px" }}>انتخاب عضو</label>
          <select
            value={selectedMember}
            onChange={(e) => { setSelectedMember(e.target.value); cancelEdit(); }}
            style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", marginBottom: "20px" }}
          >
            <option value="">یک عضو انتخاب کنید...</option>
            {members.map((m) => (
              <option key={m.member_id} value={m.member_id}>{m.first_name} (کد: {m.member_id})</option>
            ))}
          </select>

          <h3 style={{ fontSize: "16px", borderBottom: "1px solid #e5e7eb", paddingBottom: "10px" }}>برنامه‌های ثبت‌شده</h3>
          {loading ? (
            <p>در حال بارگذاری...</p>
          ) : plans.length === 0 ? (
            <p style={{ color: "#9ca3af" }}>برنامه‌ای ثبت نشده است.</p>
          ) : (
            plans.map((plan) => (
              <div key={plan.plan_id} style={{ background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", border: "1px solid #f3f4f6", display: "flex", justifyContent: "space-between", alignItems: "center" }}>
                <div>
                  <strong style={{ color: "#1f2937" }}>{plan.title}</strong>
                  <div style={{ fontSize: "12px", color: "#6b7280", marginTop: "5px" }}>
                    {plan.exercises.length} حرکت | تاریخ: {plan.start_date}
                  </div>
                </div>
                <div style={{ display: "flex", gap: "5px" }}>
                  <button onClick={() => editPlan(plan)} title="ویرایش" style={{ background: "#eff6ff", color: "#2563eb", border: "none", padding: "6px", borderRadius: "6px", cursor: "pointer" }}>
                    <Pencil size={16} />
                  </button>
                  <button onClick={() => deletePlan(plan.plan_id)} title="حذف" style={{ background: "#fee2e2", color: "#b91c1c", border: "none", padding: "6px", borderRadius: "6px", cursor: "pointer" }}>
                    <Trash2 size={16} />
                  </button>
                </div>
              </div>
            ))
          )}
        </div>

        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <form onSubmit={savePlan}>
            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "15px" }}>
              <h3 style={{ fontSize: "18px", margin: 0 }}>{editingPlanId ? "ویرایش برنامه" : "ثبت برنامه جدید"}</h3>
              {editingPlanId && (
                <button type="button" onClick={cancelEdit} style={{ background: "#f3f4f6", color: "#4b5563", border: "none", padding: "6px 12px", borderRadius: "6px", cursor: "pointer", display: "flex", alignItems: "center", gap: "5px" }}>
                  <X size={14} /> لغو ویرایش
                </button>
              )}
            </div>
            
            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "15px", marginBottom: "15px" }}>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>عنوان برنامه</label>
                <input
                  type="text"
                  value={form.title}
                  onChange={(e) => setForm({ ...form, title: e.target.value })}
                  placeholder="مثلاً برنامه حجم - هفته اول"
                  style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}
                />
              </div>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>تاریخ شروع (شمسی)</label>
                <PersianDateInput
                  value={form.start_date}
                  onChange={(v) => setForm({ ...form, start_date: v || '' })}
                />
              </div>
            </div>

            <div style={{ marginBottom: "20px" }}>
              <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>توضیحات کلی</label>
              <textarea
                value={form.description}
                onChange={(e) => setForm({ ...form, description: e.target.value })}
                rows={2}
                style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}
              />
            </div>

            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "10px" }}>
              <h4 style={{ margin: 0 }}>حرکات تمرینی</h4>
              <button type="button" onClick={addExercise} style={{ background: "#eff6ff", color: "#2563eb", border: "none", padding: "8px 12px", borderRadius: "8px", display: "flex", alignItems: "center", gap: "5px", cursor: "pointer" }}>
                <Plus size={16} /> افزودن حرکت
              </button>
            </div>

            {form.exercises.length === 0 ? (
              <p style={{ fontSize: "13px", color: "#9ca3af", textAlign: "center", padding: "20px", border: "1px dashed #d1d5db", borderRadius: "8px" }}>
                هنوز حرکتی اضافه نکرده‌اید.
              </p>
            ) : (
              form.exercises.map((ex, index) => (
                <div key={index} style={{ display: "grid", gridTemplateColumns: "1.5fr 1fr 1fr 1fr 1fr auto", gap: "10px", background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", alignItems: "end" }}>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>روز</label>
                    <select value={ex.day_of_week} onChange={(e) => updateExercise(index, "day_of_week", e.target.value)} style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }}>
                      {daysOfWeek.map((d) => <option key={d} value={d}>{d}</option>)}
                    </select>
                  </div>
                  <div style={{ gridColumn: "span 2" }}>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>نام حرکت</label>
                    <input type="text" value={ex.exercise_name} onChange={(e) => updateExercise(index, "exercise_name", e.target.value)} placeholder="مثلاً پرس سینه" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>ست</label>
                    <input type="number" value={ex.sets} onChange={(e) => updateExercise(index, "sets", e.target.value)} placeholder="4" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>تکرار</label>
                    <input type="text" value={ex.reps} onChange={(e) => updateExercise(index, "reps", e.target.value)} placeholder="12" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <button type="button" onClick={() => removeExercise(index)} style={{ background: "#fee2e2", color: "#b91c1c", border: "none", padding: "8px", borderRadius: "6px", cursor: "pointer", height: "36px", display: "flex", alignItems: "center", justifyContent: "center" }}>
                    <Trash2 size={16} />
                  </button>
                </div>
              ))
            )}

            <div style={{ display: "flex", justifyContent: "flex-end", gap: "10px", marginTop: "25px" }}>
              <button type="submit" disabled={saving} style={{ background: "#2563eb", color: "white", border: "none", padding: "10px 20px", borderRadius: "8px", display: "flex", alignItems: "center", gap: "8px", cursor: "pointer", fontWeight: "bold" }}>
                <Save size={18} />
                {saving ? "در حال ذخیره..." : (editingPlanId ? "ذخیره تغییرات" : "ذخیره برنامه")}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}