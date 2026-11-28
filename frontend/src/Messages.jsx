import { useEffect, useState } from "react";
import { Send, Inbox, Mail, MailOpen, Plus, X, User } from "lucide-react";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

export default function Messages({ accessToken, user }) {
  const [inbox, setInbox] = useState([]);
  const [sent, setSent] = useState([]);
  const [contacts, setContacts] = useState([]);
  const [unreadCount, setUnreadCount] = useState(0);
  const [activeTab, setActiveTab] = useState("inbox");
  const [loading, setLoading] = useState(true);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [showCompose, setShowCompose] = useState(false);
  const [selectedMessage, setSelectedMessage] = useState(null);
  const [composeForm, setComposeForm] = useState({ receiver_id: "", subject: "", body: "" });

  async function request(path, options = {}) {
    const res = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: { "Content-Type": "application/json", Authorization: `Bearer ${accessToken}`, ...options.headers },
    });
    const data = await res.json().catch(() => ({}));
    if (!res.ok) throw new Error(data.detail || "خطا در ارتباط با سرور");
    return data;
  }

  async function loadData() {
    setLoading(true);
    try {
      const inboxData = await request("/api/messages/inbox");
      setInbox(inboxData.messages || []);
      setUnreadCount(inboxData.unread_count || 0);

      const sentData = await request("/api/messages/sent");
      setSent(sentData.messages || []);

      const contactsData = await request("/api/messages/contacts");
      setContacts(contactsData.contacts || []);
    } catch (err) {
      setError(err.message);
    } finally {
      setLoading(false);
    }
  }

  useEffect(() => {
    if (accessToken) loadData();
  }, [accessToken]);

  async function openMessage(msg) {
    setSelectedMessage(msg);
    if (!msg.is_read) {
      try {
        await request(`/api/messages/${msg.message_id}/read`, { method: "PUT" });
        setInbox(prev => prev.map(m => m.message_id === msg.message_id ? { ...m, is_read: true } : m));
        setUnreadCount(prev => Math.max(0, prev - 1));
      } catch {}
    }
  }

  async function sendMessage(e) {
    e.preventDefault();
    setError(""); setSuccess("");
    try {
      await request("/api/messages/", {
        method: "POST",
        body: JSON.stringify(composeForm)
      });
      setSuccess("پیام با موفقیت ارسال شد.");
      setShowCompose(false);
      setComposeForm({ receiver_id: "", subject: "", body: "" });
      loadData();
    } catch (err) {
      setError(err.message);
    }
  }

  return (
    <div style={{ padding: "20px", direction: "rtl" }}>
      <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", marginBottom: "20px" }}>
        <h2 style={{ display: "flex", alignItems: "center", gap: "10px", fontSize: "22px" }}>
          <Mail size={24} color="#2563eb" /> پیام‌رسان
          {unreadCount > 0 && (
            <span style={{ background: "#ef4444", color: "white", padding: "2px 8px", borderRadius: "12px", fontSize: "12px" }}>
              {unreadCount} جدید
            </span>
          )}
        </h2>
        <button onClick={() => setShowCompose(true)} style={{ background: "#2563eb", color: "white", border: "none", padding: "10px 20px", borderRadius: "8px", cursor: "pointer", display: "flex", alignItems: "center", gap: "8px", fontWeight: "bold" }}>
          <Plus size={18} /> پیام جدید
        </button>
      </div>

      {error && <div style={{ background: "#fee2e2", color: "#b91c1c", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{error}</div>}
      {success && <div style={{ background: "#dcfce7", color: "#15803d", padding: "10px", borderRadius: "8px", marginBottom: "15px" }}>{success}</div>}

      <div style={{ display: "flex", gap: "10px", marginBottom: "20px" }}>
        <button onClick={() => setActiveTab("inbox")} style={{ background: activeTab === "inbox" ? "#2563eb" : "#f3f4f6", color: activeTab === "inbox" ? "white" : "#4b5563", border: "none", padding: "10px 20px", borderRadius: "8px", cursor: "pointer", display: "flex", alignItems: "center", gap: "8px" }}>
          <Inbox size={18} /> صندوق دریافت ({inbox.length})
        </button>
        <button onClick={() => setActiveTab("sent")} style={{ background: activeTab === "sent" ? "#2563eb" : "#f3f4f6", color: activeTab === "sent" ? "white" : "#4b5563", border: "none", padding: "10px 20px", borderRadius: "8px", cursor: "pointer", display: "flex", alignItems: "center", gap: "8px" }}>
          <Send size={18} /> ارسال‌شده ({sent.length})
        </button>
      </div>

      {loading ? <p>در حال دریافت پیام‌ها...</p> : (
        <div style={{ background: "#fff", borderRadius: "12px", border: "1px solid #e5e7eb", overflow: "hidden" }}>
          {(activeTab === "inbox" ? inbox : sent).length === 0 ? (
            <div style={{ padding: "40px", textAlign: "center", color: "#6b7280" }}>
              <Mail size={40} style={{ margin: "0 auto 15px" }} />
              <p>هیچ پیامی وجود ندارد.</p>
            </div>
          ) : (
            (activeTab === "inbox" ? inbox : sent).map(msg => (
              <div
                key={msg.message_id}
                onClick={() => openMessage(msg)}
                style={{
                  padding: "15px 20px",
                  borderBottom: "1px solid #f3f4f6",
                  cursor: "pointer",
                  background: !msg.is_read && activeTab === "inbox" ? "#eff6ff" : "white",
                  display: "flex",
                  gap: "12px",
                  alignItems: "center"
                }}
              >
                <div style={{ width: "40px", height: "40px", background: "#e0e7ff", color: "#4f46e5", borderRadius: "10px", display: "flex", alignItems: "center", justifyContent: "center" }}>
                  {!msg.is_read && activeTab === "inbox" ? <Mail size={20} /> : <MailOpen size={20} />}
                </div>
                <div style={{ flex: 1 }}>
                  <div style={{ display: "flex", justifyContent: "space-between", marginBottom: "5px" }}>
                    <strong style={{ fontSize: "14px", color: "#1f2937" }}>
                      {activeTab === "inbox" ? msg.sender_name : msg.receiver_name}
                    </strong>
                    <span style={{ fontSize: "11px", color: "#9ca3af" }}>{msg.created_at?.slice(0, 16)}</span>
                  </div>
                  <div style={{ fontSize: "13px", color: "#4b5563" }}>{msg.subject || "(بدون موضوع)"}</div>
                  <div style={{ fontSize: "12px", color: "#9ca3af", marginTop: "3px" }}>{msg.body.slice(0, 60)}{msg.body.length > 60 ? '...' : ''}</div>
                </div>
              </div>
            ))
          )}
        </div>
      )}

      {/* مودال مشاهده پیام */}
      {selectedMessage && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setSelectedMessage(null) }}>
          <section className="member-modal" style={{ maxWidth: "600px" }}>
            <div className="modal-header">
              <div>
                <h2>{selectedMessage.subject || "(بدون موضوع)"}</h2>
                <p>از: {activeTab === "inbox" ? selectedMessage.sender_name : selectedMessage.receiver_name}</p>
              </div>
              <button className="icon-button" onClick={() => setSelectedMessage(null)}><X size={20} /></button>
            </div>
            <div style={{ background: "#f9fafb", padding: "15px", borderRadius: "8px", fontSize: "14px", color: "#374151", lineHeight: "1.8" }}>
              {selectedMessage.body}
            </div>
            <div className="modal-actions">
              <button className="secondary" onClick={() => setSelectedMessage(null)}>بستن</button>
            </div>
          </section>
        </div>
      )}

      {/* مودال ارسال پیام */}
      {showCompose && (
        <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) setShowCompose(false) }}>
          <section className="member-modal" style={{ maxWidth: "600px" }}>
            <div className="modal-header">
              <div>
                <h2>ارسال پیام جدید</h2>
                <p>پیام خود را بنویسید.</p>
              </div>
              <button className="icon-button" onClick={() => setShowCompose(false)}><X size={20} /></button>
            </div>
            <form onSubmit={sendMessage}>
              <div style={{ marginBottom: "15px" }}>
                <label style={{ fontSize: "13px", display: "block", marginBottom: "5px", fontWeight: "bold" }}>گیرنده *</label>
                <select
                  value={composeForm.receiver_id}
                  onChange={e => setComposeForm({ ...composeForm, receiver_id: e.target.value })}
                  required
                  style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}
                >
                  <option value="">انتخاب گیرنده...</option>
                  {contacts.map(c => (
                    <option key={c.user_id} value={c.user_id}>{c.full_name} ({c.role === 'admin' ? 'مدیر' : c.role === 'trainer' ? 'مربی' : 'عضو'})</option>
                  ))}
                </select>
              </div>
              <div style={{ marginBottom: "15px" }}>
                <label style={{ fontSize: "13px", display: "block", marginBottom: "5px", fontWeight: "bold" }}>موضوع</label>
                <input
                  value={composeForm.subject}
                  onChange={e => setComposeForm({ ...composeForm, subject: e.target.value })}
                  style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db" }}
                  placeholder="موضوع پیام"
                />
              </div>
              <div style={{ marginBottom: "15px" }}>
                <label style={{ fontSize: "13px", display: "block", marginBottom: "5px", fontWeight: "bold" }}>متن پیام *</label>
                <textarea
                  value={composeForm.body}
                  onChange={e => setComposeForm({ ...composeForm, body: e.target.value })}
                  required
                  rows={5}
                  style={{ width: "100%", padding: "10px", borderRadius: "8px", border: "1px solid #d1d5db", resize: "vertical" }}
                  placeholder="متن پیام..."
                />
              </div>
              <div className="modal-actions">
                <button type="button" className="secondary" onClick={() => setShowCompose(false)}>انصراف</button>
                <button type="submit" style={{ background: "#2563eb", color: "white", border: "none", padding: "10px 20px", borderRadius: "8px", cursor: "pointer", fontWeight: "bold", display: "flex", alignItems: "center", gap: "8px" }}>
                  <Send size={16} /> ارسال پیام
                </button>
              </div>
            </form>
          </section>
        </div>
      )}
    </div>
  );
}