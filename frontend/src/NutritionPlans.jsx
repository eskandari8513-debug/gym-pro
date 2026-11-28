import { useEffect, useState } from "react";
import { Plus, Trash2, Save, Apple } from "lucide-react";
import DatePicker from "react-multi-date-picker";
import DateObject from "react-date-object";
import persian from "react-date-object/calendars/persian";
import persian_fa from "react-date-object/locales/persian_fa";
import gregorian from "react-date-object/calendars/gregorian";
import gregorian_en from "react-date-object/locales/gregorian_en";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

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

export default function NutritionPlans({ accessToken }) {
  const [members, setMembers] = useState([]);
  const [plans, setPlans] = useState([]);
  const [selectedMember, setSelectedMember] = useState("");
  const [loading, setLoading] = useState(false);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [form, setForm] = useState({
    title: "",
    description: "",
    start_date: new Date().toISOString().slice(0, 10),
    meals: [],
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
    request(`/api/nutrition/plans/member/${selectedMember}`)
      .then((data) => setPlans(data.plans || []))
      .catch((err) => setError(err.message))
      .finally(() => setLoading(false));
  }, [selectedMember, accessToken]);

  function addMeal() {
    setForm((prev) => ({
      ...prev,
      meals: [
        ...prev.meals,
        { meal_name: "صبحانه", food_name: "", amount: "", calories: "", protein: "", carbs: "", fat: "" },
      ],
    }));
  }

  function updateMeal(index, field, value) {
    setForm((prev) => {
      const newMeals = [...prev.meals];
      newMeals[index] = { ...newMeals[index], [field]: value };
      return { ...prev, meals: newMeals };
    });
  }

  function removeMeal(index) {
    setForm((prev) => ({ ...prev, meals: prev.meals.filter((_, i) => i !== index) }));
  }

  async function savePlan(e) {
    e.preventDefault();
    if (!selectedMember) return setError("لطفاً ابتدا یک عضو انتخاب کنید.");
    if (!form.title.trim()) return setError("عنوان برنامه الزامی است.");

    setSaving(true);
    setError("");
    setSuccess("");

    try {
      await request("/api/nutrition/plans", {
        method: "POST",
        body: JSON.stringify({
          member_id: Number(selectedMember),
          title: form.title,
          description: form.description,
          start_date: form.start_date,
          meals: form.meals.map((m) => ({
            ...m,
            calories: m.calories ? Number(m.calories) : null,
            protein: m.protein ? Number(m.protein) : null,
            carbs: m.carbs ? Number(m.carbs) : null,
            fat: m.fat ? Number(m.fat) : null,
          })),
        }),
      });
      setSuccess("برنامه غذایی ثبت شد.");
      setForm({ title: "", description: "", start_date: new Date().toISOString().slice(0, 10), meals: [] });
      const data = await request(`/api/nutrition/plans/member/${selectedMember}`);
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
        <Apple size={24} color="#10b981" />
        مدیریت برنامه‌های غذایی
      </h2>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      <div style={{ display: "grid", gridTemplateColumns: "1fr 2fr", gap: "20px" }}>
        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <label style={{ fontWeight: "bold", display: "block", marginBottom: "10px" }}>انتخاب عضو</label>
          <select value={selectedMember} onChange={(e) => setSelectedMember(e.target.value)} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", marginBottom: "20px" }}>
            <option value="">یک عضو انتخاب کنید...</option>
            {members.map((m) => <option key={m.member_id} value={m.member_id}>{m.first_name} (کد: {m.member_id})</option>)}
          </select>

          <h3 style={{ fontSize: "16px", borderBottom: "1px solid #e5e7eb", paddingBottom: "10px" }}>برنامه‌های ثبت‌شده</h3>
          {loading ? <p>در حال بارگذاری...</p> : plans.length === 0 ? <p style={{ color: "#9ca3af" }}>برنامه‌ای ثبت نشده است.</p> : (
            plans.map((plan) => (
              <div key={plan.plan_id} style={{ background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", border: "1px solid #f3f4f6" }}>
                <strong style={{ color: "#1f2937" }}>{plan.title}</strong>
                <div style={{ fontSize: "12px", color: "#6b7280", marginTop: "5px" }}>{plan.meals.length} وعده | تاریخ: {plan.start_date}</div>
              </div>
            ))
          )}
        </div>

        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <form onSubmit={savePlan}>
            <h3 style={{ fontSize: "18px", marginBottom: "15px" }}>ثبت برنامه غذایی جدید</h3>
            
            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "15px", marginBottom: "15px" }}>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>عنوان برنامه</label>
                <input type="text" value={form.title} onChange={(e) => setForm({ ...form, title: e.target.value })} placeholder="مثلاً رژیم حجم" style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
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
              <textarea value={form.description} onChange={(e) => setForm({ ...form, description: e.target.value })} rows={2} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
            </div>

            <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "10px" }}>
              <h4 style={{ margin: 0 }}>وعده‌های غذایی</h4>
              <button type="button" onClick={addMeal} style={{ background: "#ecfdf5", color: "#10b981", border: "none", padding: "8px 12px", borderRadius: "8px", display: "flex", alignItems: "center", gap: "5px", cursor: "pointer" }}>
                <Plus size={16} /> افزودن وعده
              </button>
            </div>

            {form.meals.length === 0 ? <p style={{ fontSize: "13px", color: "#9ca3af", textAlign: "center", padding: "20px", border: "1px dashed #d1d5db", borderRadius: "8px" }}>هنوز وعده‌ای اضافه نکرده‌اید.</p> : (
              form.meals.map((m, index) => (
                <div key={index} style={{ display: "grid", gridTemplateColumns: "1.5fr 2fr 1fr 1fr 1fr auto", gap: "10px", background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", alignItems: "end" }}>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>وعده</label>
                    <select value={m.meal_name} onChange={(e) => updateMeal(index, "meal_name", e.target.value)} style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }}>
                      <option value="صبحانه">صبحانه</option>
                      <option value="میان‌وعده صبح">میان‌وعده صبح</option>
                      <option value="ناهار">ناهار</option>
                      <option value="میان‌وعده عصر">میان‌وعده عصر</option>
                      <option value="شام">شام</option>
                      <option value="قبل تمرین">قبل تمرین</option>
                      <option value="بعد تمرین">بعد تمرین</option>
                    </select>
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>نام غذا</label>
                    <input type="text" value={m.food_name} onChange={(e) => updateMeal(index, "food_name", e.target.value)} placeholder="مثلاً تخم‌مرغ" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>مقدار</label>
                    <input type="text" value={m.amount} onChange={(e) => updateMeal(index, "amount", e.target.value)} placeholder="۲ عدد" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>کالری</label>
                    <input type="number" value={m.calories} onChange={(e) => updateMeal(index, "calories", e.target.value)} placeholder="اختیاری" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <div>
                    <label style={{ fontSize: "11px", color: "#6b7280" }}>پروتئین (گرم)</label>
                    <input type="number" value={m.protein} onChange={(e) => updateMeal(index, "protein", e.target.value)} placeholder="اختیاری" style={{ width: "100%", padding: "8px", borderRadius: "6px", border: "1px solid #d1d5db" }} />
                  </div>
                  <button type="button" onClick={() => removeMeal(index)} style={{ background: "#fee2e2", color: "#b91c1c", border: "none", padding: "8px", borderRadius: "6px", cursor: "pointer", height: "36px", display: "flex", alignItems: "center", justifyContent: "center" }}>
                    <Trash2 size={16} />
                  </button>
                </div>
              ))
            )}

            <div style={{ display: "flex", justifyContent: "flex-end", gap: "10px", marginTop: "25px" }}>
              <button type="submit" disabled={saving} style={{ background: "#10b981", color: "white", border: "none", padding: "10px 20px", borderRadius: "8px", display: "flex", alignItems: "center", gap: "8px", cursor: "pointer", fontWeight: "bold" }}>
                <Save size={18} /> {saving ? "در حال ذخیره..." : "ذخیره برنامه"}
              </button>
            </div>
          </form>
        </div>
      </div>
    </div>
  );
}