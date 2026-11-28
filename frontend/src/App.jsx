import { useEffect, useState } from 'react'
import DatePicker from 'react-multi-date-picker'
import DateObject from 'react-date-object'
import persian from 'react-date-object/calendars/persian'
import persian_fa from 'react-date-object/locales/persian_fa'
import gregorian from 'react-date-object/calendars/gregorian'
import gregorian_en from 'react-date-object/locales/gregorian_en'
import {
  UsersRound, Dumbbell, BriefcaseBusiness, CreditCard, ClipboardCheck,
  Pin, Sparkles, RefreshCw, LockKeyhole, Search, Plus, Pencil, Eye,
  ChevronRight, ChevronLeft, LayoutDashboard, ChartNoAxesCombined,
  X, UserRound, LogOut, Apple, UserPlus, MessageSquare, Mail
} from 'lucide-react'

import PlansSubscriptions from './PlansSubscriptions'
import FinanceReports from './FinanceReports'
import AttendanceManagement from './AttendanceManagement'
import TrainingPlans from './TrainingPlans'
import NutritionPlans from './NutritionPlans'
import MemberPanel from './MemberPanel'
import TrainerPanel from './TrainerPanel'
import Trainers from './Trainers'
import Complaints from './Complaints'
import Messages from './Messages'
import './style.css'

const API = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'

async function apiRequest(path, token = '', options = {}) {
  const response = await fetch(`${API}${path}`, {
    ...options,
    headers: {
      'Content-Type': 'application/json',
      ...(token ? { Authorization: `Bearer ${token}` } : {}),
      ...options.headers
    }
  })
  const data = await response.json().catch(() => ({}))
  if (!response.ok) {
    let message = data.detail || 'ارتباط با سرور با مشکل مواجه شد.'
    if (Array.isArray(message)) {
      message = message.map(item => item.msg || 'اطلاعات نامعتبر است.').join('، ')
    }
    throw new Error(message)
  }
  return data
}

function normalizeUser(user) {
  return {
    ...user,
    mobile: user.mobile || user.mobile_number || '',
    must_change_password: Boolean(user.must_change_password),
    member_id: user.member_id || null,
    trainer_id: user.trainer_id || null
  }
}

function formatNumber(value) {
  return Number(value || 0).toLocaleString('fa-IR')
}

function formatMoney(value) {
  return `${formatNumber(value)} تومان`
}

function normalizeGregorianDate(value) {
  if (!value) return null
  const raw = String(value).trim().slice(0, 10)
  const match = /^(\d{4})-(\d{2})-(\d{2})$/.exec(raw)
  if (!match) return null
  const year = Number(match[1])
  const month = Number(match[2])
  const day = Number(match[3])
  if (year < 1 || month < 1 || month > 12 || day < 1) return null
  const leapYear = year % 4 === 0 && (year % 100 !== 0 || year % 400 === 0)
  const monthDays = [31, leapYear ? 29 : 28, 31, 30, 31, 30, 31, 31, 30, 31, 30, 31]
  if (day > monthDays[month - 1]) return null
  return raw
}

function formatPersianDate(value) {
  if (!value) return '—'
  const isoDate = normalizeGregorianDate(value)
  if (!isoDate) return '—'
  try {
    const date = new DateObject({ date: isoDate, calendar: gregorian, locale: gregorian_en })
    return date.convert(persian, persian_fa).format('YYYY/MM/DD')
  } catch {
    return '—'
  }
}

function toGregorianDate(value) {
  if (!value) return null
  try {
    const isoDate = value.convert(gregorian, gregorian_en).format('YYYY-MM-DD')
    return normalizeGregorianDate(isoDate)
  } catch {
    return null
  }
}

function PersianDateInput({ value, onChange, placeholder }) {
  const isoDate = normalizeGregorianDate(value)
  let selectedDate = null
  if (isoDate) {
    try {
      selectedDate = new DateObject({ date: isoDate, calendar: gregorian, locale: gregorian_en }).convert(persian, persian_fa)
    } catch {
      selectedDate = null
    }
  }
  return (
    <DatePicker
      value={selectedDate}
      onChange={date => onChange(date ? toGregorianDate(date) : '')}
      calendar={persian}
      locale={persian_fa}
      calendarPosition="bottom-right"
      format="YYYY/MM/DD"
      placeholder={placeholder || 'انتخاب تاریخ'}
      editable={false}
      inputClass="persian-date-input"
    />
  )
}

function roleName(role) {
  return ({ admin: 'مدیر', employee: 'کارمند', trainer: 'مربی', member: 'عضو' })[role] || role
}

// ------------------ فرم عضو ------------------
function MemberForm({ initialData, onSubmit, onClose, saving, accessToken }) {
  const [trainers, setTrainers] = useState([]);
  const [form, setForm] = useState({
    first_name: initialData?.first_name || '',
    national_id: initialData?.national_id || '',
    phone_number: initialData?.phone_number || '',
    gender: initialData?.gender || '',
    date_of_birth: initialData?.date_of_birth || '',
    registration_date: initialData?.registration_date || '',
    start_date: initialData?.start_date || '',
    end_date: initialData?.end_date || '',
    trainer_id: initialData?.trainer_id || '',
    create_login: false,
    username: '',
    password: ''
  })

  useEffect(() => {
    if (!accessToken) return;
    fetch(`${API}/api/trainers/`, {
      headers: { Authorization: `Bearer ${accessToken}` }
    })
      .then(res => res.json())
      .then(data => setTrainers(data.trainers || []))
      .catch(() => {});
  }, [accessToken]);

  function changeField(e) {
    const { name, value, type, checked } = e.target
    setForm(previous => ({
      ...previous,
      [name]: type === 'checkbox' ? checked : value
    }))
  }

  function submit(e) {
    e.preventDefault()
    const payload = {
      ...form,
      first_name: form.first_name.trim(),
      national_id: form.national_id.trim() || null,
      phone_number: form.phone_number.trim() || null,
      gender: form.gender || null,
      date_of_birth: form.date_of_birth || null,
      registration_date: form.registration_date || null,
      start_date: form.start_date || null,
      end_date: form.end_date || null,
      trainer_id: form.trainer_id ? Number(form.trainer_id) : null
    }
    if (form.create_login) {
      payload.username = form.username.trim()
      payload.password = form.password.trim()
    } else {
      payload.username = null
      payload.password = null
    }
    onSubmit(payload)
  }

  return (
    <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) onClose() }}>
      <section className="member-modal">
        <div className="modal-header">
          <div>
            <h2>{initialData ? 'ویرایش اطلاعات عضو' : 'ثبت عضو جدید'}</h2>
            <p>اطلاعات موردنظر را وارد کنید.</p>
          </div>
          <button type="button" className="icon-button" onClick={onClose}><X size={20} /></button>
        </div>

        <form onSubmit={submit}>
          <div className="form-grid">
            <div className="form-field">
              <label>نام و نام خانوادگی *</label>
              <input name="first_name" value={form.first_name} onChange={changeField} required maxLength={100} />
            </div>
            <div className="form-field">
              <label>کد ملی</label>
              <input name="national_id" value={form.national_id} onChange={changeField} maxLength={20} />
            </div>
            <div className="form-field">
              <label>شماره تماس</label>
              <input name="phone_number" value={form.phone_number} onChange={changeField} maxLength={20} />
            </div>
            <div className="form-field">
              <label>جنسیت</label>
              <select name="gender" value={form.gender} onChange={changeField}>
                <option value="">انتخاب نشده</option>
                <option value="زن">زن</option>
                <option value="مرد">مرد</option>
              </select>
            </div>
            <div className="form-field">
              <label>تاریخ تولد</label>
              <PersianDateInput value={form.date_of_birth} onChange={v => setForm(p => ({ ...p, date_of_birth: v || '' }))} />
            </div>
            <div className="form-field">
              <label>تاریخ ثبت‌نام</label>
              <PersianDateInput value={form.registration_date} onChange={v => setForm(p => ({ ...p, registration_date: v || '' }))} />
            </div>
            <div className="form-field">
              <label>شروع عضویت</label>
              <PersianDateInput value={form.start_date} onChange={v => setForm(p => ({ ...p, start_date: v || '' }))} />
            </div>
            <div className="form-field">
              <label>پایان عضویت</label>
              <PersianDateInput value={form.end_date} onChange={v => setForm(p => ({ ...p, end_date: v || '' }))} />
            </div>
            <div className="form-field">
              <label>مربی اختصاصی</label>
              <select name="trainer_id" value={form.trainer_id} onChange={changeField}>
                <option value="">بدون مربی</option>
                {trainers.map(t => (
                  <option key={t.trainer_id} value={t.trainer_id}>{t.trainer_name}</option>
                ))}
              </select>
            </div>
          </div>

          {!initialData && (
            <div className="form-field" style={{ marginTop: '20px', background: '#f8fafc', padding: '15px', borderRadius: '8px', border: '1px solid #e2e8f0' }}>
              <label style={{ display: 'flex', alignItems: 'center', gap: '10px', cursor: 'pointer', fontWeight: 'bold', marginBottom: '10px' }}>
                <input type="checkbox" name="create_login" checked={form.create_login} onChange={changeField} style={{ width: 'auto', height: 'auto' }} />
                ساخت حساب کاربری برای این عضو
              </label>
              {form.create_login && (
                <div style={{ marginTop: '15px', display: 'grid', gridTemplateColumns: '1fr 1fr', gap: '15px' }}>
                  <div className="form-field">
                    <label>شماره موبایل (نام کاربری)</label>
                    <input name="username" value={form.username} onChange={changeField} placeholder="مثلاً 09991234567" required={form.create_login} />
                  </div>
                  <div className="form-field">
                    <label>رمز عبور اولیه</label>
                    <input type="password" name="password" value={form.password} onChange={changeField} placeholder="حداقل ۸ کاراکتر" minLength={8} required={form.create_login} />
                  </div>
                </div>
              )}
            </div>
          )}

          <div className="modal-actions">
            <button type="button" className="secondary" onClick={onClose}>انصراف</button>
            <button type="submit" disabled={saving}>{saving ? 'در حال ذخیره...' : 'ذخیره اطلاعات'}</button>
          </div>
        </form>
      </section>
    </div>
  )
}

// ------------------ جزئیات عضو ------------------
function MemberDetails({ member, onClose, onEdit }) {
  const fields = [
    ['نام عضو', member.first_name],
    ['کد ملی', member.national_id],
    ['شماره تماس', member.phone_number],
    ['جنسیت', member.gender],
    ['تاریخ تولد', formatPersianDate(member.date_of_birth)],
    ['تاریخ ثبت‌نام', formatPersianDate(member.registration_date)],
    ['شروع عضویت', formatPersianDate(member.start_date)],
    ['پایان عضویت', formatPersianDate(member.end_date)]
  ]

  return (
    <div className="modal-backdrop" onMouseDown={e => { if (e.target === e.currentTarget) onClose() }}>
      <section className="member-modal details-modal">
        <div className="modal-header">
          <div>
            <h2>جزئیات عضو</h2>
            <p>شناسه عضو: {formatNumber(member.member_id)}</p>
          </div>
          <button className="icon-button" onClick={onClose}><X size={20} /></button>
        </div>
        <div className="member-details-grid">
          {fields.map(([label, value]) => (
            <div className="detail-item" key={label}>
              <span>{label}</span>
              <strong>{value || 'ثبت نشده'}</strong>
            </div>
          ))}
        </div>
        <div className="modal-actions">
          <button className="secondary" onClick={onClose}>بستن</button>
          <button onClick={() => onEdit(member)}><Pencil size={16} /> ویرایش اطلاعات</button>
        </div>
      </section>
    </div>
  )
}

// ------------------ App ------------------
export default function App() {
  const [mobile, setMobile] = useState('')
  const [password, setPassword] = useState('')
  const [currentPassword, setCurrentPassword] = useState('')
  const [newPassword, setNewPassword] = useState('')
  const [confirmPassword, setConfirmPassword] = useState('')

  const [token, setToken] = useState(localStorage.getItem('gympro_token') || '')
  const [user, setUser] = useState(null)
  const [dashboard, setDashboard] = useState(null)
  const [alerts, setAlerts] = useState(null)

  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')
  const [loading, setLoading] = useState(false)
  const [dashboardLoading, setDashboardLoading] = useState(false)

  const [activeSection, setActiveSection] = useState('dashboard')

  const [members, setMembers] = useState([])
  const [membersTotal, setMembersTotal] = useState(0)
  const [membersLoading, setMembersLoading] = useState(false)
  const [memberSearch, setMemberSearch] = useState('')
  const [page, setPage] = useState(0)
  const pageSize = 10

  const [memberModal, setMemberModal] = useState(null)
  const [selectedMember, setSelectedMember] = useState(null)
  const [memberSaving, setMemberSaving] = useState(false)

  const [showMessagesForMember, setShowMessagesForMember] = useState(false)
  const [showMessagesForTrainer, setShowMessagesForTrainer] = useState(false)

  // state برای نشانگرهای خوانده‌نشده
  const [unreadMessages, setUnreadMessages] = useState(0)
  const [newComplaints, setNewComplaints] = useState(0)

  // تابع برای گرفتن تعداد پیام‌های خوانده‌نشده و شکایات جدید
  async function loadBadges() {
    if (!token || user?.role !== 'admin') return
    try {
      const [inboxData, complaintsData] = await Promise.all([
        apiRequest('/api/messages/inbox', token),
        apiRequest('/api/reviews/complaints', token)
      ])
      setUnreadMessages(inboxData.unread_count || 0)
      setNewComplaints((complaintsData.complaints || []).filter(c => c.status === 'new').length)
    } catch {}
  }

  useEffect(() => {
    if (token && user?.role === 'admin') {
      loadBadges()
      const interval = setInterval(loadBadges, 30000) // هر ۳۰ ثانیه
      return () => clearInterval(interval)
    }
  }, [token, user])

  useEffect(() => {
    if (!token) return
    apiRequest('/api/auth/me', token)
      .then(data => setUser(normalizeUser(data)))
      .catch(() => {
        localStorage.removeItem('gympro_token')
        setToken('')
        setUser(null)
      })
  }, [])

  async function loadDashboard() {
    setDashboardLoading(true)
    setError('')
    try {
      const data = await apiRequest('/api/admin/dashboard', token)
      setDashboard(data)
      
      const alertsData = await apiRequest('/api/alerts/dashboard', token)
      setAlerts(alertsData)
    } catch (err) {
      setError(err.message)
    } finally {
      setDashboardLoading(false)
    }
  }

  useEffect(() => {
    if (token && user?.role === 'admin' && !user.must_change_password) {
      loadDashboard()
    }
  }, [token, user])

  async function loadMembers() {
    setMembersLoading(true)
    setError('')
    try {
      const params = new URLSearchParams({
        search: memberSearch,
        skip: String(page * pageSize),
        limit: String(pageSize)
      })
      const data = await apiRequest(`/api/members/?${params.toString()}`, token)
      setMembers(data.members || [])
      setMembersTotal(data.total || 0)
    } catch (err) {
      setError(err.message)
    } finally {
      setMembersLoading(false)
    }
  }

  useEffect(() => {
    if (token && user?.role === 'admin' && activeSection === 'members') {
      loadMembers()
    }
  }, [token, user, activeSection, memberSearch, page])

  async function login(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    setLoading(true)
    try {
      const data = await apiRequest('/api/auth/login', '', {
        method: 'POST',
        body: JSON.stringify({ mobile, password })
      })
      localStorage.setItem('gympro_token', data.access_token)
      setToken(data.access_token)
      setUser(normalizeUser(data.user))
      setPassword('')
      setSuccess('با موفقیت وارد حساب کاربری شدید.')
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  async function changePassword(e) {
    e.preventDefault()
    setError('')
    setSuccess('')
    if (newPassword !== confirmPassword) {
      setError('رمز جدید و تکرار آن یکسان نیستند.')
      return
    }
    if (newPassword.length < 8) {
      setError('رمز جدید باید حداقل ۸ کاراکتر باشد.')
      return
    }
    if (new TextEncoder().encode(newPassword).length > 72) {
      setError('رمز جدید نباید بیشتر از ۷۲ بایت باشد.')
      return
    }
    setLoading(true)
    try {
      await apiRequest('/api/auth/change-password', token, {
        method: 'POST',
        body: JSON.stringify({
          current_password: currentPassword,
          new_password: newPassword
        })
      })
      setUser(previous => ({ ...previous, must_change_password: false }))
      setCurrentPassword('')
      setNewPassword('')
      setConfirmPassword('')
      setSuccess('رمز عبور با موفقیت تغییر کرد.')
    } catch (err) {
      setError(err.message)
    } finally {
      setLoading(false)
    }
  }

  function logout() {
    localStorage.removeItem('gympro_token')
    setToken('')
    setUser(null)
    setDashboard(null)
    setAlerts(null)
    setMembers([])
    setSelectedMember(null)
    setMemberModal(null)
    setActiveSection('dashboard')
    setPassword('')
    setCurrentPassword('')
    setNewPassword('')
    setConfirmPassword('')
    setError('')
    setSuccess('')
    setUnreadMessages(0)
    setNewComplaints(0)
  }

  async function saveMember(payload) {
    setMemberSaving(true)
    setError('')
    setSuccess('')
    try {
      const isEdit = memberModal?.mode === 'edit'
      const path = isEdit ? `/api/members/${memberModal.member.member_id}` : '/api/members/'
      await apiRequest(path, token, {
        method: isEdit ? 'PUT' : 'POST',
        body: JSON.stringify(payload)
      })
      setMemberModal(null)
      setSuccess(isEdit ? 'اطلاعات عضو با موفقیت ویرایش شد.' : 'عضو جدید با موفقیت ثبت شد.')
      await loadMembers()
      await loadDashboard()
    } catch (err) {
      setError(err.message)
    } finally {
      setMemberSaving(false)
    }
  }

  async function showMember(memberId) {
    setError('')
    try {
      const data = await apiRequest(`/api/members/${memberId}`, token)
      setSelectedMember(data)
    } catch (err) {
      setError(err.message)
    }
  }

  function openEdit(member) {
    setSelectedMember(null)
    setMemberModal({ mode: 'edit', member })
  }

  if (token && !user) {
    return (
      <main className="shell">
        <section className="panel">
          <div className="brand">GYM <span>PRO</span></div>
          <p className="muted">در حال دریافت اطلاعات حساب کاربری...</p>
        </section>
      </main>
    )
  }

  if (user && user.must_change_password) {
    return (
      <main className="shell">
        <section className="panel">
          <div className="brand">GYM <span>PRO</span></div>
          <div className="icon"><LockKeyhole size={30} /></div>
          <h1>تغییر رمز عبور</h1>
          <p className="muted">برای امنیت حساب کاربری، رمز عبور خود را تغییر دهید.</p>
          <form onSubmit={changePassword}>
            <label>رمز عبور فعلی</label>
            <input type="password" value={currentPassword} onChange={e => setCurrentPassword(e.target.value)} autoComplete="current-password" required />
            <label>رمز عبور جدید</label>
            <input type="password" value={newPassword} onChange={e => setNewPassword(e.target.value)} autoComplete="new-password" minLength={8} required />
            <label>تکرار رمز عبور جدید</label>
            <input type="password" value={confirmPassword} onChange={e => setConfirmPassword(e.target.value)} autoComplete="new-password" minLength={8} required />
            {error && <div className="error">{error}</div>}
            {success && <div className="notice">{success}</div>}
            <button disabled={loading}>{loading ? 'در حال ثبت...' : 'ثبت رمز عبور جدید'}</button>
          </form>
          <button className="secondary" onClick={logout}>خروج از حساب</button>
        </section>
      </main>
    )
  }

  if (!user) {
    return (
      <main className="shell">
        <form className="panel" onSubmit={login}>
          <div className="brand">GYM <span>PRO</span></div>
          <div className="icon"><Dumbbell size={30} /></div>
          <h1>ورود به باشگاه</h1>
          <p className="muted">برای ورود، اطلاعات حساب کاربری خود را وارد کنید.</p>
          <label>شماره موبایل</label>
          <input value={mobile} onChange={e => setMobile(e.target.value)} placeholder="شماره موبایل" autoComplete="username" required />
          <label>رمز عبور</label>
          <input type="password" value={password} onChange={e => setPassword(e.target.value)} placeholder="رمز عبور" autoComplete="current-password" required />
          {error && <div className="error">{error}</div>}
          <button disabled={loading}>{loading ? 'در حال ورود...' : 'ورود به حساب'}</button>
          <small>سامانه مدیریت باشگاه Gym Pro</small>
        </form>
      </main>
    )
  }

  // ---------- پنل شاگرد ----------
  if (user.role === 'member') {
    return (
      <main className="dashboard-page">
        <header className="dashboard-header">
          <div><div className="brand">GYM <span>PRO</span></div><small>پنل شاگرد</small></div>
          <div className="header-user">
            <button onClick={() => setShowMessagesForMember(!showMessagesForMember)} style={{ background: "#eff6ff", color: "#2563eb", border: "none", padding: "8px 16px", borderRadius: "8px", cursor: "pointer", display: "flex", alignItems: "center", gap: "6px", marginLeft: "10px", fontSize: "13px" }}>
              <Mail size={16} /> {showMessagesForMember ? 'بازگشت به پنل' : 'پیام‌ها'}
            </button>
            <span>شاگرد: {user.full_name}</span>
            <button className="secondary logout-button" onClick={logout}><LogOut size={16} /> خروج</button>
          </div>
        </header>
        {showMessagesForMember ? (
          <div style={{ padding: "20px" }}>
            <Messages accessToken={token} user={user} />
          </div>
        ) : (
          <MemberPanel user={user} accessToken={token} />
        )}
      </main>
    )
  }

  // ---------- پنل مربی ----------
  if (user.role === 'trainer') {
    return (
      <main className="dashboard-page">
        <header className="dashboard-header">
          <div><div className="brand">GYM <span>PRO</span></div><small>پنل مربی</small></div>
          <div className="header-user">
            <button onClick={() => setShowMessagesForTrainer(!showMessagesForTrainer)} style={{ background: "#eff6ff", color: "#2563eb", border: "none", padding: "8px 16px", borderRadius: "8px", cursor: "pointer", display: "flex", alignItems: "center", gap: "6px", marginLeft: "10px", fontSize: "13px" }}>
              <Mail size={16} /> {showMessagesForTrainer ? 'بازگشت به پنل' : 'پیام‌ها'}
            </button>
            <span>مربی: {user.full_name}</span>
            <button className="secondary logout-button" onClick={logout}><LogOut size={16} /> خروج</button>
          </div>
        </header>
        {showMessagesForTrainer ? (
          <div style={{ padding: "20px" }}>
            <Messages accessToken={token} user={user} />
          </div>
        ) : (
          <TrainerPanel user={user} accessToken={token} />
        )}
      </main>
    )
  }

  if (user.role !== 'admin') {
    return (
      <main className="shell">
        <section className="panel dashboard">
          <div className="brand">GYM <span>PRO</span></div>
          <div className="avatar">GP</div>
          <h1>خوش آمدید، {user.full_name}</h1>
          <div className="info"><span>نقش کاربری</span><b>{roleName(user.role)}</b></div>
          <p className="muted">پنل اختصاصی این نقش در مرحله بعد تکمیل می‌شود.</p>
          <button className="secondary" onClick={logout}>خروج از حساب</button>
        </section>
      </main>
    )
  }

  // ---------- پنل مدیر ----------
  const counts = dashboard?.counts || {}
  const statCards = [
    { title: 'اعضای باشگاه', value: counts.members, icon: <UsersRound /> },
    { title: 'مربیان', value: counts.trainers, icon: <Dumbbell /> },
    { title: 'کارکنان', value: counts.employees, icon: <BriefcaseBusiness /> },
    { title: 'اشتراک‌های فعال', value: counts.active_subscriptions, icon: <CreditCard /> },
    { title: 'حضور امروز', value: counts.attendance_today, icon: <ClipboardCheck /> },
    { title: 'پلن‌های فعال', value: counts.active_plans, icon: <Pin /> },
    { title: 'خدمات فعال', value: counts.active_services, icon: <Sparkles /> }
  ]
  const totalPages = Math.max(1, Math.ceil(membersTotal / pageSize))

  return (
    <main className="dashboard-page">
      <header className="dashboard-header">
        <div><div className="brand">GYM <span>PRO</span></div><small>سامانه مدیریت باشگاه</small></div>
        <div className="header-user">
          <span>مدیر: {user.full_name}</span>
          <button className="secondary logout-button" onClick={logout}><LogOut size={16} /> خروج</button>
        </div>
      </header>

      <div className="admin-layout">
        <aside className="sidebar">
          <div className="sidebar-title">منوی مدیریت</div>
          <button className={`nav-item ${activeSection === 'dashboard' ? 'active' : ''}`} onClick={() => { setActiveSection('dashboard'); setError(''); setSuccess('') }}>
            <LayoutDashboard size={19} /> داشبورد اصلی
          </button>
          <button className={`nav-item ${activeSection === 'members' ? 'active' : ''}`} onClick={() => { setActiveSection('members'); setPage(0); setError(''); setSuccess('') }}>
            <UsersRound size={19} /> مدیریت اعضا
            <span className="nav-count">{formatNumber(counts.members)}</span>
          </button>
          <button className={`nav-item ${activeSection === 'attendance' ? 'active' : ''}`} onClick={() => { setActiveSection('attendance'); setError(''); setSuccess('') }}>
            <ClipboardCheck size={19} /> حضور و غیاب
          </button>
          <button className={`nav-item ${activeSection === 'training' ? 'active' : ''}`} onClick={() => { setActiveSection('training'); setError(''); setSuccess('') }}>
            <Dumbbell size={19} /> برنامه‌های تمرینی
          </button>
          <button className={`nav-item ${activeSection === 'nutrition' ? 'active' : ''}`} onClick={() => { setActiveSection('nutrition'); setError(''); setSuccess('') }}>
            <Apple size={19} /> برنامه‌های غذایی
          </button>
          <button className={`nav-item ${activeSection === 'trainers' ? 'active' : ''}`} onClick={() => { setActiveSection('trainers'); setError(''); setSuccess('') }}>
            <UserPlus size={19} /> مدیریت مربیان
          </button>
          <button className={`nav-item ${activeSection === 'complaints' ? 'active' : ''}`} onClick={() => { setActiveSection('complaints'); setError(''); setSuccess('') }}>
            <MessageSquare size={19} /> مدیریت شکایات
            {newComplaints > 0 && (
              <span style={{ marginRight: "auto", background: "#ef4444", color: "white", padding: "2px 8px", borderRadius: "12px", fontSize: "11px" }}>
                {newComplaints}
              </span>
            )}
          </button>
          <button className={`nav-item ${activeSection === 'messages' ? 'active' : ''}`} onClick={() => { setActiveSection('messages'); setError(''); setSuccess('') }}>
            <Mail size={19} /> پیام‌رسان
            {unreadMessages > 0 && (
              <span style={{ marginRight: "auto", background: "#ef4444", color: "white", padding: "2px 8px", borderRadius: "12px", fontSize: "11px" }}>
                {unreadMessages}
              </span>
            )}
          </button>
          <button className={`nav-item ${activeSection === 'plans' ? 'active' : ''}`} onClick={() => { setActiveSection('plans'); setError(''); setSuccess('') }}>
            <CreditCard size={19} /> مدیریت پلن‌ها و اشتراک‌ها
          </button>
          <button className={`nav-item ${activeSection === 'finance' ? 'active' : ''}`} onClick={() => { setActiveSection('finance'); setError(''); setSuccess('') }}>
            <ChartNoAxesCombined size={19} /> گزارش‌های مالی
          </button>
          <div className="sidebar-note">
            <Dumbbell size={20} />
            <span>Gym Pro</span>
            <small>مدیریت هوشمند باشگاه</small>
          </div>
        </aside>

        <section className="main-content">
          {error && <div className="error page-message">{error}</div>}
          {success && <div className="notice page-message">{success}</div>}

          {activeSection === 'dashboard' && (
            <>
              <section className="dashboard-welcome">
                <div><h1>داشبورد مدیریت</h1><p>نمای کلی وضعیت باشگاه شما</p></div>
                <button onClick={loadDashboard} disabled={dashboardLoading}>
                  <RefreshCw size={16} /> {dashboardLoading ? 'در حال بروزرسانی...' : 'بروزرسانی اطلاعات'}
                </button>
              </section>
              <section className="stats-grid">
                {statCards.map((item, index) => (
                  <article className="stat-card" key={index}>
                    <div className="stat-icon">{item.icon}</div>
                    <span>{item.title}</span>
                    <strong>{formatNumber(item.value)}</strong>
                  </article>
                ))}
              </section>

              <section className="income-grid">
                <article className="income-card"><span>مجموع دریافتی ثبت‌شده</span><strong>{formatMoney(dashboard?.income?.total)}</strong></article>
                <article className="income-card"><span>دریافتی ماه جاری</span><strong>{formatMoney(dashboard?.income?.monthly)}</strong></article>
              </section>

              {alerts && (
                <section style={{ marginTop: "25px" }}>
                  <h2 style={{ fontSize: "18px", marginBottom: "15px" }}>🔔 هشدارها و یادآوری‌ها</h2>
                  <div style={{ display: "grid", gridTemplateColumns: "repeat(2, 1fr)", gap: "15px" }}>
                    {alerts.expiring_subscriptions.length > 0 && (
                      <div style={{ background: "#fff7ed", border: "1px solid #fed7aa", borderRadius: "12px", padding: "15px" }}>
                        <h3 style={{ fontSize: "14px", color: "#c2410c", marginBottom: "10px" }}>
                          ⚠️ اشتراک‌های در حال انقضا ({alerts.expiring_subscriptions.length})
                        </h3>
                        {alerts.expiring_subscriptions.slice(0, 5).map(item => (
                          <div key={item.member_id} style={{ fontSize: "12px", color: "#7c2d12", padding: "5px 0", borderBottom: "1px dashed #fed7aa" }}>
                            {item.member_name} — {item.days_left} روز مانده
                          </div>
                        ))}
                      </div>
                    )}
                    {alerts.debts.length > 0 && (
                      <div style={{ background: "#fef2f2", border: "1px solid #fecaca", borderRadius: "12px", padding: "15px" }}>
                        <h3 style={{ fontSize: "14px", color: "#b91c1c", marginBottom: "10px" }}>
                          💰 بدهی‌های معوق ({alerts.debts.length})
                        </h3>
                        {alerts.debts.slice(0, 5).map(item => (
                          <div key={item.member_id} style={{ fontSize: "12px", color: "#7f1d1d", padding: "5px 0", borderBottom: "1px dashed #fecaca" }}>
                            {item.member_name} — {item.debt.toLocaleString('fa-IR')} تومان
                          </div>
                        ))}
                      </div>
                    )}
                    {alerts.inactive_members.length > 0 && (
                      <div style={{ background: "#f9fafb", border: "1px solid #e5e7eb", borderRadius: "12px", padding: "15px" }}>
                        <h3 style={{ fontSize: "14px", color: "#4b5563", marginBottom: "10px" }}>
                          😴 شاگردان غیرفعال ({alerts.inactive_members.length})
                        </h3>
                        {alerts.inactive_members.slice(0, 5).map(item => (
                          <div key={item.member_id} style={{ fontSize: "12px", color: "#374151", padding: "5px 0", borderBottom: "1px dashed #e5e7eb" }}>
                            {item.member_name}
                          </div>
                        ))}
                      </div>
                    )}
                    {alerts.birthdays.length > 0 && (
                      <div style={{ background: "#fdf2f8", border: "1px solid #fbcfe8", borderRadius: "12px", padding: "15px" }}>
                        <h3 style={{ fontSize: "14px", color: "#be185d", marginBottom: "10px" }}>
                          🎂 تولد امروز ({alerts.birthdays.length})
                        </h3>
                        {alerts.birthdays.map(item => (
                          <div key={item.member_id} style={{ fontSize: "12px", color: "#831843", padding: "5px 0", borderBottom: "1px dashed #fbcfe8" }}>
                            {item.member_name} 🎉
                          </div>
                        ))}
                      </div>
                    )}
                  </div>
                </section>
              )}

              <section className="payments-panel">
                <h2>آخرین پرداخت‌ها</h2>
                <div className="table-wrapper">
                  <table>
                    <thead>
                      <tr><th>شناسه</th><th>نام عضو</th><th>مبلغ</th><th>نوع پرداخت</th><th>تاریخ پرداخت</th></tr>
                    </thead>
                    <tbody>
                      {dashboard?.recent_payments?.length > 0 ? (
                        dashboard.recent_payments.map(payment => (
                          <tr key={payment.Payment_ID}>
                            <td>{formatNumber(payment.Payment_ID)}</td>
                            <td>{payment.MemberName || '—'}</td>
                            <td>{formatMoney(payment.Amount)}</td>
                            <td>{payment.PaymentType || '—'}</td>
                            <td>{formatPersianDate(payment.PaymentDate)}</td>
                          </tr>
                        ))
                      ) : (
                        <tr><td colSpan="5">{dashboardLoading ? 'در حال دریافت اطلاعات...' : 'پرداختی برای نمایش وجود ندارد.'}</td></tr>
                      )}
                    </tbody>
                  </table>
                </div>
              </section>
            </>
          )}

          {activeSection === 'members' && (
            <>
              <section className="section-heading">
                <div><h1>مدیریت اعضای باشگاه</h1><p>ثبت، جست‌وجو و مدیریت اطلاعات اعضا</p></div>
                <button className="add-member-button" onClick={() => setMemberModal({ mode: 'create' })}><Plus size={18} /> ثبت عضو جدید</button>
              </section>
              <section className="member-summary">
                <div className="member-summary-icon"><UsersRound size={24} /></div>
                <div><span>تعداد کل اعضا</span><strong>{formatNumber(membersTotal)}</strong></div>
              </section>
              <section className="members-panel">
                <div className="members-toolbar">
                  <div><h2>فهرست اعضا</h2><p>اطلاعات اعضای ثبت‌شده در سامانه</p></div>
                  <button className="refresh-button" onClick={loadMembers} disabled={membersLoading}><RefreshCw size={16} /> بروزرسانی</button>
                </div>
                <div className="search-box">
                  <Search size={19} />
                  <input value={memberSearch} onChange={e => { setMemberSearch(e.target.value); setPage(0) }} placeholder="جست‌وجو بر اساس نام، کد ملی یا شماره تماس..." />
                  {memberSearch && <button className="clear-search" onClick={() => setMemberSearch('')} aria-label="پاک کردن جست‌وجو"><X size={16} /></button>}
                </div>
                <div className="table-wrapper">
                  <table className="members-table">
                    <thead><tr><th>شناسه</th><th>نام عضو</th><th>کد ملی</th><th>شماره تماس</th><th>جنسیت</th><th>تاریخ ثبت‌نام</th><th>عملیات</th></tr></thead>
                    <tbody>
                      {membersLoading ? <tr><td colSpan="7" className="empty-row">در حال دریافت اطلاعات اعضا...</td></tr> : members.length > 0 ? (
                        members.map(member => (
                          <tr key={member.member_id}>
                            <td>#{formatNumber(member.member_id)}</td>
                            <td className="member-name-cell"><span className="member-avatar"><UserRound size={17} /></span>{member.first_name}</td>
                            <td>{member.national_id || '—'}</td>
                            <td>{member.phone_number || '—'}</td>
                            <td>{member.gender || '—'}</td>
                            <td>{formatPersianDate(member.registration_date)}</td>
                            <td>
                              <div className="table-actions">
                                <button className="action-button view-action" title="مشاهده جزئیات" onClick={() => showMember(member.member_id)}><Eye size={17} /></button>
                                <button className="action-button edit-action" title="ویرایش عضو" onClick={() => openEdit(member)}><Pencil size={17} /></button>
                              </div>
                            </td>
                          </tr>
                        ))
                      ) : <tr><td colSpan="7" className="empty-row">{memberSearch ? 'عضوی با این مشخصات پیدا نشد.' : 'هنوز عضوی ثبت نشده است.'}</td></tr>}
                    </tbody>
                  </table>
                </div>
                <div className="pagination">
                  <span>نمایش {formatNumber(members.length)} از {formatNumber(membersTotal)} عضو</span>
                  <div className="pagination-controls">
                    <button className="page-button" disabled={page === 0 || membersLoading} onClick={() => setPage(previous => Math.max(0, previous - 1))}><ChevronRight size={17} /> قبلی</button>
                    <span>صفحه {formatNumber(page + 1)} از {formatNumber(totalPages)}</span>
                    <button className="page-button" disabled={page + 1 >= totalPages || membersLoading} onClick={() => setPage(previous => previous + 1)}>بعدی <ChevronLeft size={17} /></button>
                  </div>
                </div>
              </section>
            </>
          )}

          {activeSection === 'plans' && <PlansSubscriptions accessToken={token} />}
          {activeSection === 'finance' && <FinanceReports accessToken={token} />}
          {activeSection === 'attendance' && <AttendanceManagement accessToken={token} />}
          {activeSection === 'training' && <TrainingPlans accessToken={token} />}
          {activeSection === 'nutrition' && <NutritionPlans accessToken={token} />}
          {activeSection === 'trainers' && <Trainers accessToken={token} />}
          {activeSection === 'complaints' && <Complaints accessToken={token} />}
          {activeSection === 'messages' && <Messages accessToken={token} user={user} />}
        </section>
      </div>

      <footer className="dashboard-footer">Gym Pro | پنل مدیریت باشگاه</footer>

      {memberModal && (
        <MemberForm
          initialData={memberModal.mode === 'edit' ? memberModal.member : null}
          saving={memberSaving}
          onClose={() => setMemberModal(null)}
          onSubmit={saveMember}
          accessToken={token}
        />
      )}

      {selectedMember && (
        <MemberDetails
          member={selectedMember}
          onClose={() => setSelectedMember(null)}
          onEdit={openEdit}
        />
      )}
    </main>
  )
}