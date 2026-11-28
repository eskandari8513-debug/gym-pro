import { useEffect, useState } from "react";
import { MessageSquare, CheckCircle, Clock, X, Save } from "lucide-react";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

export default function Complaints({ accessToken }) {
  const [complaints, setComplaints] = useState([]);
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [selectedComplaint, setSelectedComplaint] = useState(null);
  const [responseText, setResponseText] = useState("");
  const [newStatus, setNewStatus] = useState("in_progress");

  async function request(path, options = {}) {
    const res = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: { "Content-Type": "application/json", Authorization: `Bearer ${accessToken}`, ...options.headers },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.detail || "خطا در ارتباط با سرور");
    return data;
  }

  useEffect(() => {
    if (!accessToken) return;
    setLoading(true);
    request("/api/reviews/complaints")
      .then(data => setComplaints(data.complaints || []))
      .catch(err => setError(err.message))
      .finally(() => setLoading(false));
  }, [accessToken]);

  function openComplaint(complaint) {
    setSelectedComplaint(complaint);
    setResponseText(complaint.response || "");
    setNewStatus(complaint.status || "in_progress");
  }

  async function saveResponse() {
    if (!selectedComplaint) return;
    setError(""); setSuccess("");
    try {
      await request(`/api/reviews/complaints/${selectedComplaint.complaint_id}`, {
        method: "PUT",
        body: JSON.stringify({ status: newStatus, response: responseText })
      });
      setSuccess("پاسخ با موفقیت ثبت شد.");
      setSelectedComplaint(null);
      
      const data = await request("/api/reviews/complaints");
      setComplaints(data.complaints || []);
    } catch (err) {
      setError(err.message);
    }
  }

  const statusColors = {
    new: { bg: "#fef3c7", color: "#92400e", label: "جدید" },
    in_progress: { bg: "#dbeafe", color: "#1e40af", label: "در حال بررسی" },
    resolved: { bg: "#d1fae5", color: "#065f46", label: "حل شده" },
    closed: { bg: "#e5e7eb", color: "#4b5563", label: "بسته شده" }
  };

  return (
    <div style={{ padding: "20px", direction: "rtl" }}>
      <h2 style={{ display: "flex", alignItems: "center", gap: "10px", fontSize: "22px", marginBottom: "20px" }}>
        <MessageSquare size={24} color="#b91c1c" /> مدیریت شکایات
      </h2>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      {loading ? <p>در حال دریافت اطلاعات...</p> : complaints.length === 0 ? (
        <div style={{ background: "#fff", padding: "40px", textAlign: "center", borderRadius: "16px", border: "1px solid #e5e7eb" }}>
          <CheckCircle size={40} color="#10b981" style={{ margin: "0 auto 15px" }} />
          <h3 style={{ color: "#4b5563" }}>هیچ شکایتی ثبت نشده است.</h3>
        </div>
      ) : (
        <div style={{ display: "grid", gap: "15px" }}>
          {complaints.map(c => {
            const statusInfo = statusColors[c.status] || statusColors.new;
            return (
              <div key={c.complaint_id} style={{ background: "#fff", padding: "20px", borderRadius: "12px", border: "1px solid #e5e7eb" }}>
                <div style={{ display: "flex", justifyContent: "space-between", alignItems: "flex-start", marginBottom: "10px" }}>
                  <div>
                    <h3 style={{ fontSize: "16px", color: "#1f2937", margin: "0 0 5px" }}>{c.subject}</h3>
                    <div style={{ fontSize: "12px", color: "#6b7280" }}>
                      از طرف: {c.member_name} | تاریخ: {c.created_at?.slice(0, 10)}
                    </div>
                  </div>
                  <span style={{ background: statusInfo.bg, color: statusInfo.color, padding: "4px 10px", borderRadius: "20px", fontSize: "11px", fontWeight: "bold" }}>
                    {statusInfo.label}
                  </span>
                </div>
                {c.description && <p style={{ fontSize: "13px", color: "#4b5563", margin: "10px 0" }}>{c.description}</p>}
                {c.response && (
                  <div style={{ background: "#ecfdf5", padding: "10px", borderRadius: "6px", fontSize: "12px", color: "#065f46", marginTop: "10px" }}>
                    <strong>پاسخ شما: </strong>{c.response}
                  </div>
                )}
                <button onClick={() => openComplaint(c)} style={{ marginTop: "15px", background: "#eff6ff", color: "#2563eb", border: "none", padding: "8px 16px", borderRadius: "8px", cursor: "pointer", fontSize: "13px", fontWeight: "bold" }}>
                  {c.response ? "ویرایش پاسخ" : "پاسخ دادن"}
                </button>
              </div>
            );
          })}
        </div>
      )}

      {/* مودال پاسخ */}
      {selectedComplaint && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setSelectedComplaint(null) }}>
          <section className="member-modal" style={{ maxWidth: "600px" }}>
            <div className="modal-header">
              <div>
                <h2>پاسخ به شکایت</h2>
                <p>{selectedComplaint.subject}</p>
              </div>
              <button type="button" className="icon-button" onClick={() => setSelectedComplaint(null)}><X size={20} /></button>
            </div>

            <div style={{ marginBottom: "20px" }}>
              <label style={{ fontSize: "14px", display: "block", marginBottom: "8px", fontWeight: "bold" }}>وضعیت جدید</label>
              <select value={newStatus} onChange={e => setNewStatus(e.target.value)} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}>
                <option value="new">جدید</option>
                <option value="in_progress">در حال بررسی</option>
                <option value="resolved">حل شده</option>
                <option value="closed">بسته شده</option>
              </select>
            </div>

            <div style={{ marginBottom: "20px" }}>
              <label style={{ fontSize: "14px", display: "block", marginBottom: "8px", fontWeight: "bold" }}>پاسخ شما</label>
              <textarea value={responseText} onChange={e => setResponseText(e.target.value)} rows={5} style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", resize: "vertical" }} placeholder="پاسخ خود را به شاگرد بنویسید..." />
            </div>

            <div className="modal-actions">
              <button type="button" className="secondary" onClick={() => setSelectedComplaint(null)}>انصراف</button>
              <button onClick={saveResponse} style={{ background: "#10b981", color: "white", border: "none", padding: "10px 20px", borderRadius: "8px", cursor: "pointer", fontWeight: "bold", display: "flex", alignItems: "center", gap: "8px" }}>
                <Save size={16} /> ذخیره پاسخ
              </button>
            </div>
          </section>
        </div>
      )}
    </div>
  );
}