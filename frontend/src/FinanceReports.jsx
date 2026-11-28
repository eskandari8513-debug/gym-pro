import { useCallback, useEffect, useMemo, useState } from 'react'
import * as XLSX from 'xlsx-js-style'
import {
  RefreshCw,
  Wallet,
  CalendarDays,
  HandCoins,
  CreditCard,
  Banknote,
  ReceiptText,
  ChartNoAxesCombined,
  CircleDollarSign,
  Landmark,
  Activity,
  ShieldCheck,
  Search,
  Download,
  Filter,
  X
} from 'lucide-react'

import DatePicker from 'react-multi-date-picker'
import DateObject from 'react-date-object'
import persian from 'react-date-object/calendars/persian'
import persian_fa from 'react-date-object/locales/persian_fa'
import gregorian from 'react-date-object/calendars/gregorian'
import gregorian_en from 'react-date-object/locales/gregorian_en'

import './finance-report.css'

const API = import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'

// --- استایل‌های اکسل ---
const DARK = '17243A'
const DARK_LIGHT = '263750'
const GOLD = 'C9A45C'
const LIGHT_GOLD = 'F6EEDC'
const WHITE = 'FFFFFF'
const TEXT = '263244'
const BORDER = 'E3E7ED'

function cellStyle({ fill = WHITE, color = TEXT, bold = false, size = 10, align = 'center' } = {}) {
  return {
    fill: { patternType: 'solid', fgColor: { rgb: fill } },
    font: { name: 'Tahoma', sz: size, bold, color: { rgb: color } },
    alignment: { horizontal: align, vertical: 'center', wrapText: true },
    border: { bottom: { style: 'thin', color: { rgb: BORDER } } }
  }
}

function setCell(sheet, address, value, style) {
  sheet[address] = {
    t: typeof value === 'number' ? 'n' : 's',
    v: value,
    s: style
  }
}

// --- توابع کمکی ---
function number(value) { return Number(value || 0).toLocaleString('fa-IR') }
function money(value) { return `${number(value)} تومان` }

function persianDate(value) {
  if (!value) return '—'
  const parts = String(value).slice(0, 10).split('-').map(Number)
  if (parts.length !== 3 || parts.some(Number.isNaN)) return '—'
  const date = new Date(Date.UTC(parts[0], parts[1] - 1, parts[2], 12))
  return new Intl.DateTimeFormat('fa-IR-u-ca-persian', { year: 'numeric', month: '2-digit', day: '2-digit', timeZone: 'UTC' }).format(date)
}

function toGregorianDate(date) {
  if (!date) return ''
  return new DateObject(date).convert(gregorian, gregorian_en).format('YYYY-MM-DD')
}

function methodName(method) {
  const names = { cash: 'نقدی', card: 'کارت‌خوان', bank_transfer: 'انتقال بانکی' }
  return names[String(method || '').toLowerCase()] || method || 'نامشخص'
}

function paymentTypeName(type) {
  const names = { subscription: 'اشتراک', service: 'خدمات' }
  return names[String(type || '').toLowerCase()] || type || 'نامشخص'
}

function paymentMethodIcon(method) {
  const value = String(method || '').toLowerCase()
  if (value === 'cash') return <Banknote size={18} />
  if (value === 'card') return <CreditCard size={18} />
  return <Landmark size={18} />
}

export default function FinanceReports({ accessToken }) {
  const [report, setReport] = useState(null)
  const [loading, setLoading] = useState(false)
  const [error, setError] = useState('')

  const [startDate, setStartDate] = useState(null)
  const [endDate, setEndDate] = useState(null)
  const [appliedStartDate, setAppliedStartDate] = useState(null)
  const [appliedEndDate, setAppliedEndDate] = useState(null)

  const [searchText, setSearchText] = useState('')
  const [selectedMethod, setSelectedMethod] = useState('all')
  const [selectedType, setSelectedType] = useState('all')

  const loadReport = useCallback(async (selectedStartDate = null, selectedEndDate = null) => {
    const startDateGregorian = toGregorianDate(selectedStartDate)
    const endDateGregorian = toGregorianDate(selectedEndDate)

    if (startDateGregorian && endDateGregorian && startDateGregorian > endDateGregorian) {
      setError('تاریخ شروع نمی‌تواند بعد از تاریخ پایان باشد.')
      return
    }

    setLoading(true)
    setError('')

    try {
      const params = new URLSearchParams()
      if (startDateGregorian) params.append('start_date', startDateGregorian)
      if (endDateGregorian) params.append('end_date', endDateGregorian)

      const query = params.toString()
      const url = `${API}/api/admin/financial-report${query ? `?${query}` : ''}`

      const response = await fetch(url, {
        headers: { 'Content-Type': 'application/json', Authorization: `Bearer ${accessToken}` }
      })

      const data = await response.json().catch(() => ({}))

      if (!response.ok) {
        let message = data.detail || 'دریافت گزارش مالی با مشکل مواجه شد.'
        if (Array.isArray(message)) message = message.map(item => item.msg || '').join('، ')
        throw new Error(message)
      }

      setReport(data)
      setAppliedStartDate(selectedStartDate)
      setAppliedEndDate(selectedEndDate)
    } catch (err) {
      setError(err.message || 'ارتباط با سرور برقرار نشد.')
    } finally {
      setLoading(false)
    }
  }, [accessToken])

  useEffect(() => { loadReport(null, null) }, [loadReport])

  const payments = report?.payments || []
  const methods = report?.payment_methods || []
  const debt = report?.outstanding_debt || {}
  const totalIncome = Number(report?.total_income || 0)

  const subscriptionIncome = useMemo(() => payments.reduce((sum, p) => String(p.payment_type).toLowerCase() === 'subscription' ? sum + Number(p.amount || 0) : sum, 0), [payments])
  const serviceIncome = useMemo(() => payments.reduce((sum, p) => String(p.payment_type).toLowerCase() === 'service' ? sum + Number(p.amount || 0) : sum, 0), [payments])
  const methodTotal = useMemo(() => methods.reduce((sum, item) => sum + Number(item.total_amount || 0), 0), [methods])
  const methodCount = useMemo(() => methods.reduce((sum, item) => sum + Number(item.payment_count || 0), 0), [methods])

  const filteredPayments = useMemo(() => {
    return payments.filter(payment => {
      const memberName = String(payment.member_name || '').toLowerCase()
      const search = searchText.trim().toLowerCase()
      const matchesSearch = !search || memberName.includes(search)
      const matchesMethod = selectedMethod === 'all' || String(payment.payment_method || '').toLowerCase() === selectedMethod
      const matchesType = selectedType === 'all' || String(payment.payment_type || '').toLowerCase() === selectedType
      return matchesSearch && matchesMethod && matchesType
    })
  }, [payments, searchText, selectedMethod, selectedType])

  const methodColors = ['#2563eb', '#10b981', '#f59e0b', '#8b5cf6', '#06b6d4']
  let currentAngle = 0
  const chartParts = methods.map((item, index) => {
    const amount = Number(item.total_amount || 0)
    const percent = methodTotal > 0 ? (amount / methodTotal) * 100 : 0
    const start = currentAngle
    const end = currentAngle + percent * 3.6
    currentAngle = end
    return { ...item, amount, percent, color: methodColors[index % methodColors.length], start, end }
  })
  const donutBackground = chartParts.length ? `conic-gradient(${chartParts.map(item => `${item.color} ${item.start}deg ${item.end}deg`).join(', ')})` : '#e8edf5'

  const clearFilters = () => {
    setStartDate(null); setEndDate(null); setSearchText(''); setSelectedMethod('all'); setSelectedType('all'); loadReport(null, null)
  }

  // --- خروجی اکسل حرفه‌ای ---
  const exportToExcel = () => {
    if (!filteredPayments.length) {
      alert('تراکنشی برای خروجی گرفتن وجود ندارد.')
      return
    }

    const workbook = XLSX.utils.book_new()
    const sheet = {}

    // تنظیمات ادغام سلول‌ها
    sheet['!merges'] = [
      { s: { r: 0, c: 0 }, e: { r: 0, c: 6 } },
      { s: { r: 1, c: 0 }, e: { r: 1, c: 6 } },
      { s: { r: 2, c: 0 }, e: { r: 2, c: 6 } },
      { s: { r: 3, c: 0 }, e: { r: 3, c: 6 } },
    ]

    // عنوان و سربرگ
    setCell(sheet, 'A1', 'GYM PRO', cellStyle({ fill: DARK, color: GOLD, bold: true, size: 16 }))
    setCell(sheet, 'A2', 'گزارش مالی باشگاه', cellStyle({ fill: DARK_LIGHT, color: WHITE, bold: true, size: 12 }))
    setCell(sheet, 'A3', `مجموع درآمد: ${money(totalIncome)}`, cellStyle({ fill: LIGHT_GOLD, color: DARK, bold: true, size: 11 }))
    setCell(sheet, 'A4', `تعداد تراکنش‌ها: ${number(filteredPayments.length)}`, cellStyle({ fill: LIGHT_GOLD, color: DARK, bold: true, size: 11 }))

    // سربرگ جدول
    const headers = ['شناسه', 'نام عضو', 'مبلغ (تومان)', 'روش پرداخت', 'نوع پرداخت', 'تاریخ', 'توضیحات']
    headers.forEach((h, i) => {
      setCell(sheet, XLSX.utils.encode_cell({ r: 5, c: i }), h, cellStyle({ fill: DARK, color: GOLD, bold: true, size: 10 }))
    })

    // بدنه جدول
    filteredPayments.forEach((payment, index) => {
      const row = index + 6
      const fill = index % 2 === 0 ? WHITE : 'F7F7F4'
      setCell(sheet, `A${row}`, number(payment.payment_id), cellStyle({ fill, size: 9 }))
      setCell(sheet, `B${row}`, payment.member_name || '—', cellStyle({ fill, size: 9, align: 'right' }))
      setCell(sheet, `C${row}`, number(payment.amount), cellStyle({ fill, size: 9 }))
      setCell(sheet, `D${row}`, methodName(payment.payment_method), cellStyle({ fill, size: 9 }))
      setCell(sheet, `E${row}`, paymentTypeName(payment.payment_type), cellStyle({ fill, size: 9 }))
      setCell(sheet, `F${row}`, persianDate(payment.payment_date), cellStyle({ fill, size: 9 }))
      setCell(sheet, `G${row}`, payment.description || '—', cellStyle({ fill, size: 9, align: 'right' }))
    })

    // تعیین محدوده و ستون‌ها
    sheet['!ref'] = `A1:G${5 + filteredPayments.length}`
    sheet['!cols'] = [
      { wch: 8 }, { wch: 20 }, { wch: 15 }, { wch: 15 }, { wch: 12 }, { wch: 12 }, { wch: 30 }
    ]

    XLSX.utils.book_append_sheet(workbook, sheet, 'گزارش مالی')
    XLSX.writeFile(workbook, 'Gym-Pro-Financial-Report.xlsx')
  }

  // ------------------- رندر -------------------
  return (
    <div className="finance-report-page" dir="rtl">
      {/* سربرگ */}
      <header className="finance-report-heading">
        <div className="finance-heading-title">
          <div className="finance-heading-icon"><ChartNoAxesCombined size={24} /></div>
          <div><h1>گزارش‌های مالی</h1><p>مرکز تحلیل درآمد، پرداخت‌ها و بدهی‌های باشگاه Gym Pro</p></div>
        </div>
        <button className="finance-refresh" onClick={() => loadReport(appliedStartDate, appliedEndDate)} disabled={loading}>
          <RefreshCw size={17} className={loading ? 'finance-spinning' : ''} />
          {loading ? 'در حال بروزرسانی...' : 'بروزرسانی گزارش'}
        </button>
      </header>

      {error && <div className="finance-error"><span>{error}</span><button onClick={() => loadReport(appliedStartDate, appliedEndDate)}>تلاش مجدد</button></div>}
      {loading && !report && <div className="finance-loading"><RefreshCw size={25} className="finance-spinning" /><span>در حال دریافت اطلاعات مالی...</span></div>}

      {report && (
        <>
          {/* فیلتر تاریخ شمسی */}
          <section className="finance-panel finance-filters">
            <div className="finance-panel-heading">
              <div><div className="finance-panel-icon blue"><Filter size={20} /></div><div><h2>فیلتر گزارش مالی</h2><p>انتخاب بازه زمانی موردنظر برای مشاهده تراکنش‌ها</p></div></div>
            </div>
            <div className="finance-filter-fields">
              <label><span>از تاریخ</span><DatePicker value={startDate} onChange={date => setStartDate(date || null)} calendar={persian} locale={persian_fa} calendarPosition="bottom-right" format="YYYY/MM/DD" inputClass="finance-jalali-date-input" placeholder="انتخاب تاریخ شروع" editable={false} clearable maxDate={endDate || undefined} /></label>
              <label><span>تا تاریخ</span><DatePicker value={endDate} onChange={date => setEndDate(date || null)} calendar={persian} locale={persian_fa} calendarPosition="bottom-right" format="YYYY/MM/DD" inputClass="finance-jalali-date-input" placeholder="انتخاب تاریخ پایان" editable={false} clearable minDate={startDate || undefined} /></label>
              <button className="finance-filter-button" onClick={() => loadReport(startDate, endDate)} disabled={loading}><Search size={17} /> اعمال فیلتر تاریخ</button>
              <button className="finance-clear-button" onClick={clearFilters}><X size={17} /> پاک کردن فیلترها</button>
            </div>
          </section>

          {/* خلاصه درآمد */}
          <section className="finance-section">
            <div className="finance-section-heading"><div><span className="finance-eyebrow">FINANCIAL OVERVIEW</span><h2>خلاصه درآمد</h2><p>مجموع دریافتی در بازه انتخاب‌شده</p></div><div className="finance-heading-badge"><Activity size={16} /> وضعیت مالی</div></div>
            <div className="finance-kpi-grid">
              <article className="finance-kpi finance-kpi-primary"><div className="finance-kpi-top"><div className="finance-kpi-icon"><Wallet size={21} /></div><span className="finance-kpi-label">مجموع دریافتی</span></div><strong>{money(totalIncome)}</strong><small><ShieldCheck size={14} /> مجموع پرداخت‌های ثبت‌شده در بازه انتخابی</small></article>
              <article className="finance-kpi finance-kpi-blue"><div className="finance-kpi-top"><div className="finance-kpi-icon"><ReceiptText size={21} /></div><span className="finance-kpi-label">درآمد اشتراک‌ها</span></div><strong>{money(subscriptionIncome)}</strong><small>پرداخت‌های مربوط به اشتراک اعضا</small></article>
              <article className="finance-kpi finance-kpi-green"><div className="finance-kpi-top"><div className="finance-kpi-icon"><CircleDollarSign size={21} /></div><span className="finance-kpi-label">درآمد خدمات</span></div><strong>{money(serviceIncome)}</strong><small>پرداخت‌های مربوط به خدمات جانبی</small></article>
              <article className="finance-kpi finance-kpi-indigo"><div className="finance-kpi-top"><div className="finance-kpi-icon"><CalendarDays size={21} /></div><span className="finance-kpi-label">تعداد تراکنش‌ها</span></div><strong>{number(payments.length)}</strong><small>تعداد پرداخت‌های بازه انتخابی</small></article>
            </div>
          </section>

          {/* نمودار و بدهی */}
          <section className="finance-analytics-grid">
            <article className="finance-panel finance-donut-panel">
              <div className="finance-panel-heading"><div><div className="finance-panel-icon green"><CreditCard size={20} /></div><div><h2>سهم روش‌های پرداخت</h2><p>مقایسه مجموع مبالغ بر اساس روش پرداخت</p></div></div></div>
              {chartParts.length ? (
                <div className="finance-donut-content">
                  <div className="finance-donut" style={{ background: donutBackground }}><div className="finance-donut-center"><span>مجموع پرداخت‌ها</span><strong>{money(methodTotal)}</strong><small>{number(methodCount)} تراکنش</small></div></div>
                  <div className="finance-legend">
                    {chartParts.map((item, index) => (
                      <div className="finance-legend-item" key={index}><div className="finance-legend-name"><span className="finance-legend-dot" style={{ background: item.color }} /><span>{methodName(item.payment_method)}</span></div><strong>{Math.round(item.percent).toLocaleString('fa-IR')}٪</strong><small>{money(item.amount)}</small></div>
                    ))}
                  </div>
                </div>
              ) : <div className="finance-empty">اطلاعاتی برای روش‌های پرداخت وجود ندارد.</div>}
            </article>

            <article className="finance-panel finance-transaction-summary">
              <div className="finance-panel-heading"><div><div className="finance-panel-icon navy"><ReceiptText size={20} /></div><div><h2>خلاصه تراکنش‌ها</h2><p>آمار پرداخت‌های بازه انتخابی</p></div></div></div>
              <div className="finance-summary-list">
                <div className="finance-summary-item"><div className="finance-summary-icon"><ReceiptText size={18} /></div><div><span>تعداد کل پرداخت‌ها</span><strong>{number(payments.length)} پرداخت</strong></div></div>
                <div className="finance-summary-item"><div className="finance-summary-icon"><Wallet size={18} /></div><div><span>مجموع مبلغ روش‌های پرداخت</span><strong>{money(methodTotal)}</strong></div></div>
                <div className="finance-summary-item"><div className="finance-summary-icon"><CreditCard size={18} /></div><div><span>تعداد روش‌های پرداخت</span><strong>{number(methods.length)} روش</strong></div></div>
              </div>
              <div className="finance-summary-footer"><ShieldCheck size={16} /> اطلاعات بر اساس تراکنش‌های ثبت‌شده در سامانه است.</div>
            </article>
          </section>

          {/* جدول تراکنش‌ها */}
          <section className="finance-panel finance-transactions">
            <div className="finance-panel-heading finance-table-heading">
              <div><div className="finance-panel-icon blue"><Banknote size={20} /></div><div><h2>تراکنش‌های مالی</h2><p>جست‌وجو و بررسی پرداخت‌های ثبت‌شده</p></div></div>
              <button className="finance-export-button" onClick={exportToExcel} disabled={!filteredPayments.length}><Download size={17} /> خروجی Excel</button>
            </div>
            <div className="finance-table-filters">
              <div className="finance-search-box"><Search size={18} /><input type="text" placeholder="جست‌وجوی نام عضو..." value={searchText} onChange={e => setSearchText(e.target.value)} /></div>
              <select value={selectedMethod} onChange={e => setSelectedMethod(e.target.value)}><option value="all">همه روش‌های پرداخت</option><option value="cash">نقدی</option><option value="card">کارت‌خوان</option><option value="bank_transfer">انتقال بانکی</option></select>
              <select value={selectedType} onChange={e => setSelectedType(e.target.value)}><option value="all">همه انواع پرداخت</option><option value="subscription">اشتراک</option><option value="service">خدمات</option></select>
            </div>
            <div className="finance-record-count">{number(filteredPayments.length)} تراکنش از {number(payments.length)} تراکنش</div>
            <div className="finance-table-scroll">
              <table>
                <thead><tr><th>شناسه</th><th>نام عضو</th><th>مبلغ پرداخت</th><th>روش پرداخت</th><th>بابت</th><th>تاریخ</th><th>توضیحات</th></tr></thead>
                <tbody>
                  {filteredPayments.length ? filteredPayments.map(payment => (
                    <tr key={payment.payment_id}>
                      <td><span className="finance-id">#{number(payment.payment_id)}</span></td>
                      <td className="finance-member-name">{payment.member_name || '—'}</td>
                      <td className="finance-amount">{money(payment.amount)}</td>
                      <td><span className="finance-method-chip">{paymentMethodIcon(payment.payment_method)}{methodName(payment.payment_method)}</span></td>
                      <td><span className={`finance-type-chip ${String(payment.payment_type || '').toLowerCase()}`}>{paymentTypeName(payment.payment_type)}</span></td>
                      <td>{persianDate(payment.payment_date)}</td>
                      <td>{payment.description || '—'}</td>
                    </tr>
                  )) : <tr><td colSpan="7" className="finance-empty">تراکنشی با این مشخصات پیدا نشد.</td></tr>}
                </tbody>
              </table>
            </div>
            <div className="finance-table-footer"><span><ShieldCheck size={15} /> اطلاعات بر اساس داده‌های دریافتی از API گزارش مالی است.</span><span>Gym Pro Financial Report</span></div>
          </section>
        </>
      )}
      <footer className="finance-report-footer"><span>Gym Pro</span><span>سامانه مدیریت هوشمند باشگاه</span></footer>
    </div>
  )
}