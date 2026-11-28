import { useEffect, useState } from "react";
import { UserPlus, User } from "lucide-react";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

export default function Trainers({ accessToken }) {
  const [trainers, setTrainers] = useState([]);
  const [loading, setLoading] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [form, setForm] = useState({
    trainer_name: "",
    phone_number: "",
    specialty: "",
    salary: "",
    trainer_type: "خصوصی",
    create_login: false,
    password: ""
  });

  async function request(path, options = {}) {
    try {
      const res = await fetch(`${API_URL}${path}`, {
        ...options,
        headers: {
          "Content-Type": "application/json",
          Authorization: `Bearer ${accessToken}`,
          ...options.headers,
        },
      });
      
      const data = await res.json().catch(() => ({}));

      if (!res.ok) {
        let message = "خطای نامشخص";
        if (data.detail) {
          if (typeof data.detail === 'string') {
            message = data.detail;
          } else if (Array.isArray(data.detail)) {
            message = data.detail.map(item => item.msg || JSON.stringify(item)).join('، ');
          } else {
            message = JSON.stringify(data.detail);
          }
        }
        throw new Error(message);
      }
      
      return data;
    } catch (err) {
      if (err instanceof Error) {
        throw err;
      }
      throw new Error("خطا در ارتباط با سرور");
    }
  }

  useEffect(() => {
    if (!accessToken) return;
    setLoading(true);
    request("/api/trainers/")
      .then((data) => setTrainers(data.trainers || []))
      .catch((err) => setError(err.message || String(err)))
      .finally(() => setLoading(false));
  }, [accessToken]);

  function handleChange(e) {
    const { name, value, type, checked } = e.target;
    setForm(prev => ({ ...prev, [name]: type === 'checkbox' ? checked : value }));
  }

  async function saveTrainer(e) {
    e.preventDefault();
    setLoading(true);
    setError("");
    setSuccess("");

    try {
      // آماده‌سازی داده‌ها
      const payload = {
        trainer_name: form.trainer_name.trim(),
        phone_number: form.phone_number.trim() || null,
        specialty: form.specialty.trim() || null,
        salary: form.salary ? Number(form.salary) : null,
        trainer_type: form.trainer_type,
        create_login: form.create_login,
        password: form.create_login ? form.password : null
      };

      await request("/api/trainers/", {
        method: "POST",
        body: JSON.stringify(payload),
      });

      setSuccess("مربی با موفقیت ثبت شد.");
      setForm({ trainer_name: "", phone_number: "", specialty: "", salary: "", trainer_type: "خصوصی", create_login: false, password: "" });
      
      const data = await request("/api/trainers/");
      setTrainers(data.trainers || []);
    } catch (err) {
      setError(err.message || "خطای نامشخص در ثبت مربی");
    } finally {
      setLoading(false);
    }
  }

  return (
    <div style={{ padding: "20px", direction: "rtl" }}>
      <h2 style={{ display: "flex", alignItems: "center", gap: "10px" }}>
        <UserPlus size={24} color="#2563eb" />
        مدیریت مربیان
      </h2>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      <div style={{ display: "grid", gridTemplateColumns: "1fr 2fr", gap: "20px" }}>
        
        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <h3 style={{ fontSize: "16px", marginBottom: "15px" }}>فهرست مربیان</h3>
          {loading ? <p>در حال بارگذاری...</p> : trainers.length === 0 ? <p style={{ color: "#9ca3af" }}>مربی‌ای ثبت نشده است.</p> : (
            trainers.map(t => (
              <div key={t.trainer_id} style={{ background: "#f9fafb", padding: "12px", borderRadius: "8px", marginBottom: "10px", display: "flex", alignItems: "center", gap: "10px" }}>
                <User size={20} color="#6b7280" />
                <div>
                  <strong style={{ display: "block", color: "#1f2937" }}>{t.trainer_name}</strong>
                  <span style={{ fontSize: "12px", color: "#6b7280" }}>{t.specialty || 'بدون تخصص'} | {t.trainer_type}</span>
                </div>
              </div>
            ))
          )}
        </div>

        <div style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
          <form onSubmit={saveTrainer}>
            <h3 style={{ fontSize: "18px", marginBottom: "15px" }}>ثبت مربی جدید</h3>
            
            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "15px", marginBottom: "15px" }}>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>نام مربی *</label>
                <input name="trainer_name" value={form.trainer_name} onChange={handleChange} required style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
              </div>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>شماره تماس</label>
                <input name="phone_number" value={form.phone_number} onChange={handleChange} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
              </div>
            </div>

            <div style={{ display: "grid", gridTemplateColumns: "1fr 1fr", gap: "15px", marginBottom: "15px" }}>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>تخصص</label>
                <input name="specialty" value={form.specialty} onChange={handleChange} placeholder="مثلاً بدنسازی، کاراته" style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
              </div>
              <div>
                <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>حقوق (تومان)</label>
                <input type="number" name="salary" value={form.salary} onChange={handleChange} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
              </div>
            </div>

            <div style={{ marginBottom: "15px" }}>
              <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>نوع مربی</label>
              <select name="trainer_type" value={form.trainer_type} onChange={handleChange} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}>
                <option value="خصوصی">خصوصی</option>
                <option value="گروهی">گروهی</option>
                <option value="آنلاین">آنلاین</option>
              </select>
            </div>

            <div style={{ background: "#f8fafc", padding: "15px", borderRadius: "8px", border: "1px solid #e2e8f0", marginBottom: "20px" }}>
              <label style={{ display: "flex", alignItems: "center", gap: "10px", cursor: "pointer", fontWeight: "bold" }}>
                <input type="checkbox" name="create_login" checked={form.create_login} onChange={handleChange} style={{ width: "auto", height: "auto" }} />
                ساخت حساب کاربری برای مربی
              </label>
              
              {form.create_login && (
                <div style={{ marginTop: "15px" }}>
                  <label style={{ fontSize: "14px", marginBottom: "5px", display: "block" }}>رمز عبور</label>
                  <input type="password" name="password" value={form.password} onChange={handleChange} required={form.create_login} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }} />
                  <small style={{ color: "#6b7280", display: "block", marginTop: "5px" }}>نام کاربری همان شماره تماس خواهد بود.</small>
                </div>
              )}
            </div>

            <button type="submit" disabled={loading} style={{ width: "100%", background: "#2563eb", color: "white", border: "none", padding: "12px", borderRadius: "8px", fontWeight: "bold", cursor: "pointer" }}>
              {loading ? "در حال ثبت..." : "ثبت مربی"}
            </button>
          </form>
        </div>
      </div>
    </div>
  );
}