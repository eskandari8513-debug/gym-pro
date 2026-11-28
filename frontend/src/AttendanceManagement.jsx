
import { useEffect, useMemo, useState } from 'react'
import moment from 'jalali-moment'
import * as XLSX from 'xlsx-js-style'
import {
  RefreshCw,
  Search,
  Fingerprint,
  Camera,
  LogIn,
  LogOut,
  CalendarDays,
  Clock3,
  UsersRound,
  CheckCircle2,
  AlertCircle,
  Activity,
  ClipboardCheck,
  FileSpreadsheet
} from 'lucide-react'

const API_URL =
  import.meta.env.VITE_API_URL || 'http://127.0.0.1:8000'

const GOLD = 'C9A45C'
const DARK = '17243A'
const DARK_LIGHT = '263750'
const LIGHT_GOLD = 'F6EEDC'
const WHITE = 'FFFFFF'
const TEXT = '263244'
const MUTED = '748094'
const BORDER = 'E3E7ED'

// تبدیل اعداد فارسی و عربی به انگلیسی
function normalizeDigits(value) {
  const persian = '۰۱۲۳۴۵۶۷۸۹'
  const arabic = '٠١٢٣٤٥٦٧٨٩'

  return String(value).replace(/[۰-۹٠-٩]/g, digit => {
    const index = persian.indexOf(digit)

    if (index !== -1) return String(index)

    return String(arabic.indexOf(digit))
  })
}

// تاریخ امروز شمسی
function getTodayJalali() {
  return moment().locale('fa').format('jYYYY/jMM/jDD')
}

// تبدیل تاریخ شمسی به میلادی برای API
function jalaliToGregorian(value) {
  const normalized = normalizeDigits(value).replace(/-/g, '/')
  const date = moment(normalized, 'jYYYY/jMM/jDD', true)

  if (!date.isValid()) {
    throw new Error('تاریخ واردشده معتبر نیست. مثال: ۱۴۰۵/۰۸/۲۰')
  }

  return date.format('YYYY-MM-DD')
}

// نمایش تاریخ شمسی
function formatDate(value) {
  if (!value) return '—'

  const dateText = String(value).slice(0, 10)
  const date = moment(dateText, 'YYYY-MM-DD', true)

  if (!date.isValid()) return value

  return date.locale('fa').format('jYYYY/jMM/jDD')
}

// نمایش ساعت
function formatTime(value) {
  if (!value) return '—'
  return String(value).slice(0, 8)
}

// نمایش اعداد فارسی
function formatNumber(value) {
  return Number(value || 0).toLocaleString('fa-IR')
}

// دریافت نام عضو
function getMemberName(member) {
  return (
    member.full_name ||
    member.FullName ||
    member.name ||
    `${member.first_name || ''} ${member.last_name || ''}`.trim() ||
    `عضو شماره ${member.member_id || member.Member_ID || ''}`
  )
}

// دریافت شناسه عضو
function getMemberId(member) {
  return member.member_id ?? member.Member_ID ?? member.id
}

// تبدیل نوع تردد
function getActionLabel(action) {
  if (action === 'ورود' || action === 'entry' || action === 'in') {
    return 'ورود'
  }

  if (action === 'خروج' || action === 'exit' || action === 'out') {
    return 'خروج'
  }

  return action || 'نامشخص'
}

// تبدیل نوع دستگاه
function getDeviceLabel(device) {
  const devices = {
    manual: 'ثبت دستی',
    fingerprint: 'اثر انگشت',
    face: 'تشخیص چهره',
    simulator: 'شبیه‌ساز',
    fingerprint_simulator: 'شبیه‌ساز اثر انگشت',
    face_simulator: 'شبیه‌ساز تشخیص چهره'
  }

  return devices[device] || device || '—'
}

/* =========================================
   طراحی خروجی اکسل Gym Pro
========================================= */

// استایل عمومی سلول
function cellStyle({
  fill = WHITE,
  color = TEXT,
  bold = false,
  size = 10,
  align = 'center',
  borderColor = BORDER
} = {}) {
  return {
    fill: {
      patternType: 'solid',
      fgColor: { rgb: fill }
    },
    font: {
      name: 'Tahoma',
      sz: size,
      bold,
      color: { rgb: color }
    },
    alignment: {
      horizontal: align,
      vertical: 'center',
      wrapText: true
    },
    border: {
      bottom: {
        style: 'thin',
        color: { rgb: borderColor }
      }
    }
  }
}

// اعمال استایل روی محدوده سلول‌ها
function styleRange(sheet, startRow, endRow, startCol, endCol, style) {
  for (let row = startRow; row <= endRow; row++) {
    for (let col = startCol; col <= endCol; col++) {
      const address = XLSX.utils.encode_cell({
        r: row,
        c: col
      })

      if (!sheet[address]) {
        sheet[address] = { t: 's', v: '' }
      }

      sheet[address].s = style
    }
  }
}

// ایجاد سلول با مقدار و استایل
function setCell(sheet, address, value, style) {
  sheet[address] = {
    t: typeof value === 'number' ? 'n' : 's',
    v: value,
    s: style
  }
}

// ساخت برگه خلاصه مدیریتی
function createSummarySheet({
  selectedDate,
  totalMembers,
  totalEntries,
  totalExits,
  currentlyInside,
  filteredCount,
  search,
  actionFilter
}) {
  const sheet = {}

  sheet['!merges'] = [
    // سربرگ
    { s: { r: 0, c: 0 }, e: { r: 0, c: 7 } },
    { s: { r: 1, c: 0 }, e: { r: 1, c: 7 } },

    // عناوین کارت‌ها
    { s: { r: 3, c: 0 }, e: { r: 3, c: 1 } },
    { s: { r: 3, c: 2 }, e: { r: 3, c: 3 } },
    { s: { r: 3, c: 4 }, e: { r: 3, c: 5 } },
    { s: { r: 3, c: 6 }, e: { r: 3, c: 7 } },

    // مقادیر کارت‌ها
    { s: { r: 4, c: 0 }, e: { r: 4, c: 1 } },
    { s: { r: 4, c: 2 }, e: { r: 4, c: 3 } },
    { s: { r: 4, c: 4 }, e: { r: 4, c: 5 } },
    { s: { r: 4, c: 6 }, e: { r: 4, c: 7 } },

    // مشخصات گزارش
    { s: { r: 7, c: 0 }, e: { r: 7, c: 7 } },

    { s: { r: 8, c: 0 }, e: { r: 8, c: 1 } },
    { s: { r: 8, c: 2 }, e: { r: 8, c: 7 } },

    { s: { r: 9, c: 0 }, e: { r: 9, c: 1 } },
    { s: { r: 9, c: 2 }, e: { r: 9, c: 7 } },

    { s: { r: 10, c: 0 }, e: { r: 10, c: 1 } },
    { s: { r: 10, c: 2 }, e: { r: 10, c: 7 } },

    { s: { r: 11, c: 0 }, e: { r: 11, c: 1 } },
    { s: { r: 11, c: 2 }, e: { r: 11, c: 7 } },

    // پاورقی
    { s: { r: 13, c: 0 }, e: { r: 13, c: 7 } }
  ]

  // عنوان اصلی
  setCell(sheet, 'A1', 'GYM PRO', cellStyle({
    fill: DARK,
    color: GOLD,
    bold: true,
    size: 16,
    borderColor: DARK
  }))

  // زیرعنوان
  setCell(sheet, 'A2', 'گزارش مدیریتی حضور و غیاب باشگاه', cellStyle({
    fill: DARK_LIGHT,
    color: WHITE,
    bold: true,
    size: 10,
    borderColor: DARK_LIGHT
  }))

  // اطلاعات آماری
  const cards = [
    {
      col: 0,
      title: 'کل اعضای باشگاه',
      value: totalMembers
    },
    {
      col: 2,
      title: 'تعداد ورود',
      value: totalEntries
    },
    {
      col: 4,
      title: 'تعداد خروج',
      value: totalExits
    },
    {
      col: 6,
      title: 'افراد حاضر',
      value: currentlyInside
    }
  ]

  cards.forEach(card => {
    const titleAddress = XLSX.utils.encode_cell({
      r: 3,
      c: card.col
    })

    const valueAddress = XLSX.utils.encode_cell({
      r: 4,
      c: card.col
    })

    setCell(sheet, titleAddress, card.title, cellStyle({
      fill: DARK,
      color: GOLD,
      bold: true,
      size: 9,
      borderColor: GOLD
    }))

    setCell(sheet, valueAddress, Number(card.value || 0), cellStyle({
      fill: LIGHT_GOLD,
      color: DARK,
      bold: true,
      size: 15,
      borderColor: GOLD
    }))
  })

  // عنوان بخش مشخصات
  setCell(sheet, 'A8', 'مشخصات گزارش', cellStyle({
    fill: DARK,
    color: GOLD,
    bold: true,
    size: 10,
    borderColor: DARK
  }))

  const details = [
    ['تاریخ گزارش', selectedDate],
    ['تعداد رکوردهای نمایش‌داده‌شده', filteredCount],
    [
      'نوع تردد',
      actionFilter === 'all' ? 'همه ترددها' : actionFilter
    ],
    ['عبارت جست‌وجو', search || 'بدون جست‌وجو']
  ]

  details.forEach((item, index) => {
    const row = index + 9

    setCell(sheet, `A${row}`, item[0], cellStyle({
      fill: LIGHT_GOLD,
      color: DARK,
      bold: true,
      size: 9,
      align: 'right'
    }))

    setCell(sheet, `C${row}`, item[1], cellStyle({
      fill: WHITE,
      color: TEXT,
      size: 9,
      align: 'right'
    }))
  })

  // پاورقی
  setCell(sheet, 'A14', 'GYM PRO | سامانه مدیریت باشگاه', cellStyle({
    fill: DARK,
    color: GOLD,
    bold: true,
    size: 9,
    borderColor: DARK
  }))

  sheet['!ref'] = 'A1:H14'

  sheet['!cols'] = Array.from(
    { length: 8 },
    () => ({ wch: 13 })
  )

  sheet['!rows'] = [
    { hpt: 25 },
    { hpt: 22 },
    { hpt: 8 },
    { hpt: 21 },
    { hpt: 25 },
    { hpt: 8 },
    { hpt: 8 },
    { hpt: 22 },
    { hpt: 20 },
    { hpt: 20 },
    { hpt: 20 },
    { hpt: 20 },
    { hpt: 8 },
    { hpt: 21 }
  ]

  sheet['!pageSetup'] = {
    paperSize: 9,
    orientation: 'landscape',
    fitToWidth: 1,
    fitToHeight: 1
  }

  sheet['!margins'] = {
    left: 0.3,
    right: 0.3,
    top: 0.3,
    bottom: 0.3
  }

  return sheet
}

// ساخت برگه جزئیات تردد
function createRecordsSheet(excelRecords, selectedDate) {
  const headers = [
    'ردیف',
    'شماره عضویت',
    'نام عضو',
    'تاریخ شمسی',
    'ساعت',
    'نوع تردد',
    'دستگاه ثبت‌کننده'
  ]

  const rows = [
    ['GYM PRO'],
    ['گزارش جزئیات ورود و خروج اعضا'],
    [`تاریخ گزارش: ${selectedDate}`],
    headers,
    ...excelRecords.map(record => [
      record.row,
      record.memberId,
      record.name,
      record.date,
      record.time,
      record.action,
      record.device
    ])
  ]

  const sheet = XLSX.utils.aoa_to_sheet(rows)

  sheet['!merges'] = [
    { s: { r: 0, c: 0 }, e: { r: 0, c: 6 } },
    { s: { r: 1, c: 0 }, e: { r: 1, c: 6 } },
    { s: { r: 2, c: 0 }, e: { r: 2, c: 6 } }
  ]

  // سربرگ
  styleRange(sheet, 0, 0, 0, 6, cellStyle({
    fill: DARK,
    color: GOLD,
    bold: true,
    size: 16,
    borderColor: DARK
  }))

  styleRange(sheet, 1, 1, 0, 6, cellStyle({
    fill: DARK_LIGHT,
    color: WHITE,
    bold: true,
    size: 10,
    borderColor: DARK_LIGHT
  }))

  styleRange(sheet, 2, 2, 0, 6, cellStyle({
    fill: LIGHT_GOLD,
    color: DARK,
    size: 9
  }))

  // عنوان ستون‌ها
  styleRange(sheet, 3, 3, 0, 6, cellStyle({
    fill: DARK,
    color: GOLD,
    bold: true,
    size: 9,
    borderColor: GOLD
  }))

  // ردیف‌های اطلاعات
  for (let row = 4; row < rows.length; row++) {
    styleRange(
      sheet,
      row,
      row,
      0,
      6,
      cellStyle({
        fill: row % 2 === 0 ? WHITE : 'F7F7F4',
        color: TEXT,
        size: 9
      })
    )

    const actionCell = `F${row + 1}`
    const action = sheet[actionCell]?.v

    if (action === 'ورود') {
      sheet[actionCell].s = cellStyle({
        fill: 'EAF3EC',
        color: '34734A',
        bold: true,
        size: 9
      })
    }

    if (action === 'خروج') {
      sheet[actionCell].s = cellStyle({
        fill: 'F8ECE9',
        color: 'A64F43',
        bold: true,
        size: 9
      })
    }
  }

  sheet['!ref'] = `A1:G${Math.max(4, rows.length)}`

  sheet['!cols'] = [
    { wch: 7 },
    { wch: 13 },
    { wch: 22 },
    { wch: 14 },
    { wch: 11 },
    { wch: 11 },
    { wch: 21 }
  ]

  sheet['!rows'] = [
    { hpt: 25 },
    { hpt: 21 },
    { hpt: 19 },
    { hpt: 22 },
    ...excelRecords.map(() => ({ hpt: 19 }))
  ]

  sheet['!autofilter'] = {
    ref: `A4:G${Math.max(4, rows.length)}`
  }

  sheet['!pageSetup'] = {
    paperSize: 9,
    orientation: 'landscape',
    fitToWidth: 1,
    fitToHeight: 0
  }

  sheet['!margins'] = {
    left: 0.25,
    right: 0.25,
    top: 0.3,
    bottom: 0.3
  }

  return sheet
}

/* =========================================
   کامپوننت اصلی حضور و غیاب
========================================= */

export default function AttendanceManagement({ accessToken }) {
  const [members, setMembers] = useState([])
  const [records, setRecords] = useState([])
  const [summary, setSummary] = useState({})

  const [selectedDate, setSelectedDate] = useState(getTodayJalali())
  const [search, setSearch] = useState('')
  const [actionFilter, setActionFilter] = useState('all')
  const [selectedMember, setSelectedMember] = useState('')
  const [selectedAction, setSelectedAction] = useState('ورود')

  const [loading, setLoading] = useState(true)
  const [saving, setSaving] = useState(false)
  const [error, setError] = useState('')
  const [success, setSuccess] = useState('')

  // درخواست به بک‌اند
  async function request(path, options = {}) {
    const response = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: {
        'Content-Type': 'application/json',
        ...(accessToken
          ? { Authorization: `Bearer ${accessToken}` }
          : {}),
        ...options.headers
      }
    })

    const data = await response.json().catch(() => ({}))

    if (!response.ok) {
      let message = data.detail || 'عملیات با خطا مواجه شد.'

      if (Array.isArray(message)) {
        message = message
          .map(item => item.msg || 'اطلاعات نامعتبر است.')
          .join('، ')
      }

      throw new Error(
        typeof message === 'string'
          ? message
          : 'اطلاعات ارسالی معتبر نیست.'
      )
    }

    return data
  }

  // دریافت اطلاعات
  async function loadData(showLoader = true) {
    if (showLoader) setLoading(true)

    setError('')

    try {
      const gregorianDate = jalaliToGregorian(selectedDate)

      const params = new URLSearchParams({
        date: gregorianDate
      })

      const [memberData, summaryData, recordData] = await Promise.all([
        request('/api/attendance/members'),
        request(`/api/attendance/summary?${params.toString()}`),
        request(`/api/attendance/records?${params.toString()}`)
      ])

      setMembers(
        Array.isArray(memberData)
          ? memberData
          : memberData.members || []
      )

      setSummary(summaryData || {})

      setRecords(
        Array.isArray(recordData)
          ? recordData
          : recordData.records || []
      )
    } catch (err) {
      setError(err.message)
    } finally {
      if (showLoader) setLoading(false)
    }
  }

  useEffect(() => {
    if (accessToken) loadData()
  }, [accessToken, selectedDate])

  // فیلتر رکوردها
  const filteredRecords = useMemo(() => {
    return records.filter(record => {
      const name =
        record.member_name ||
        record.MemberName ||
        record.full_name ||
        record.FullName ||
        ''

      const memberId =
        record.member_id ??
        record.Member_ID ??
        ''

      const normalizedSearch = normalizeDigits(search).toLowerCase()

      const matchesSearch =
        String(name).toLowerCase().includes(normalizedSearch) ||
        String(memberId).includes(normalizedSearch)

      const action = getActionLabel(
        record.action_type || record.ActionType
      )

      return (
        matchesSearch &&
        (actionFilter === 'all' || action === actionFilter)
      )
    })
  }, [records, search, actionFilter])

  // نمایش پیام
  function showMessage(message) {
    setSuccess(message)
    setError('')

    setTimeout(() => setSuccess(''), 4000)
  }

  // ثبت دستی ورود یا خروج
  async function registerEvent(actionType, deviceType = 'manual') {
    if (!selectedMember) {
      setError('ابتدا یکی از اعضای باشگاه را انتخاب کنید.')
      return
    }

    setSaving(true)
    setError('')
    setSuccess('')

    try {
      await request('/api/attendance/event', {
        method: 'POST',
        body: JSON.stringify({
          member_id: Number(selectedMember),
          action_type: actionType,
          device_type: deviceType
        })
      })

      showMessage(`عملیات ${actionType} با موفقیت ثبت شد.`)
      await loadData(false)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  // شبیه‌سازی دستگاه
  async function simulateDevice(deviceType) {
    if (!selectedMember) {
      setError('ابتدا یکی از اعضای باشگاه را انتخاب کنید.')
      return
    }

    setSaving(true)
    setError('')
    setSuccess('')

    try {
      await request('/api/attendance/simulate', {
        method: 'POST',
        body: JSON.stringify({
          member_id: Number(selectedMember),
          action_type: selectedAction,
          device_type: deviceType
        })
      })

      showMessage(
        `ثبت ${selectedAction} با شبیه‌ساز با موفقیت انجام شد.`
      )

      await loadData(false)
    } catch (err) {
      setError(err.message)
    } finally {
      setSaving(false)
    }
  }

  // آمار روزانه
  const totalEntries =
    summary.total_entries ??
    summary.entries ??
    summary.entry_count ??
    records.filter(r =>
      getActionLabel(r.action_type || r.ActionType) === 'ورود'
    ).length

  const totalExits =
    summary.total_exits ??
    summary.exits ??
    summary.exit_count ??
    records.filter(r =>
      getActionLabel(r.action_type || r.ActionType) === 'خروج'
    ).length

  const currentlyInside =
    summary.currently_inside ??
    summary.inside_count ??
    summary.present_count ??
    0

  const totalMembers =
    summary.total_members ??
    summary.members_count ??
    members.length

  // تغییر تاریخ
  function handleDateChange(value) {
    setSelectedDate(normalizeDigits(value))
  }

  // اعتبارسنجی تاریخ
  function handleDateBlur() {
    try {
      const gregorian = jalaliToGregorian(selectedDate)

      const normalized = moment(gregorian, 'YYYY-MM-DD')
        .locale('fa')
        .format('jYYYY/jMM/jDD')

      setSelectedDate(normalized)
    } catch {
      setError('تاریخ شمسی معتبر نیست. نمونه صحیح: ۱۴۰۵/۰۸/۲۰')
    }
  }

  /* =========================================
     خروجی اکسل
  ========================================= */

  function exportToExcel() {
    try {
      if (filteredRecords.length === 0) {
        setError('رکوردی برای دریافت خروجی اکسل وجود ندارد.')
        setSuccess('')
        return
      }

      // آماده‌سازی رکوردها
      const excelRecords = filteredRecords.map((record, index) => {
        const name =
          record.member_name ||
          record.MemberName ||
          record.full_name ||
          record.FullName ||
          'عضو باشگاه'

        const memberId =
          record.member_id ??
          record.Member_ID ??
          '—'

        const date =
          record.attendance_date ||
          record.AttendanceDate ||
          record.date

        const time =
          record.attendance_time ||
          record.AttendanceTime ||
          record.time

        const action = getActionLabel(
          record.action_type || record.ActionType
        )

        const device =
          record.device_type ||
          record.DeviceType

        return {
          row: index + 1,
          memberId,
          name,
          date: formatDate(date),
          time: formatTime(time),
          action,
          device: getDeviceLabel(device)
        }
      })

      const workbook = XLSX.utils.book_new()

      // برگه خلاصه مدیریتی
      const summarySheet = createSummarySheet({
        selectedDate,
        totalMembers,
        totalEntries,
        totalExits,
        currentlyInside,
        filteredCount: excelRecords.length,
        search,
        actionFilter
      })

      // برگه جزئیات تردد
      const recordsSheet = createRecordsSheet(
        excelRecords,
        selectedDate
      )

      XLSX.utils.book_append_sheet(
        workbook,
        summarySheet,
        'گزارش مدیریتی'
      )

      XLSX.utils.book_append_sheet(
        workbook,
        recordsSheet,
        'جزئیات تردد'
      )

      workbook.Props = {
        Title: 'گزارش حضور و غیاب Gym Pro',
        Subject: 'گزارش مدیریتی ورود و خروج اعضا',
        Author: 'Gym Pro',
        Company: 'Gym Pro'
      }

      const safeDate = normalizeDigits(selectedDate).replace(/\//g, '-')

      const fileName = `Gym-Pro-Attendance-${safeDate}.xlsx`

      XLSX.writeFile(workbook, fileName)

      showMessage('گزارش اکسل با موفقیت دریافت شد.')
    } catch (err) {
      setError('ساخت فایل اکسل با خطا مواجه شد: ' + err.message)
      setSuccess('')
    }
  }

  /* =========================================
     رابط کاربری
  ========================================= */

  return (
    <div className="attendance-page" dir="rtl">

      <style>{`
        .attendance-page {
          width: 100%;
          color: #252b38;
          font-family: inherit;
        }

        .attendance-page * {
          box-sizing: border-box;
        }

        .attendance-heading {
          display: flex;
          justify-content: space-between;
          align-items: center;
          gap: 15px;
          margin-bottom: 25px;
          flex-wrap: wrap;
        }

        .attendance-heading h1 {
          font-size: 24px;
          margin: 0 0 8px;
        }

        .attendance-heading p {
          color: #858b98;
          font-size: 13px;
          margin: 0;
        }

        .attendance-refresh {
          display: flex;
          align-items: center;
          gap: 8px;
          border: 1px solid #e5e7eb;
          background: white;
          padding: 10px 16px;
          border-radius: 10px;
          cursor: pointer;
          font-family: inherit;
        }

        .attendance-stats {
          display: grid;
          grid-template-columns: repeat(4, minmax(0, 1fr));
          gap: 15px;
          margin-bottom: 25px;
        }

        .attendance-stat {
          background: white;
          border: 1px solid #edf0f4;
          border-radius: 14px;
          padding: 19px;
          display: flex;
          align-items: center;
          gap: 13px;
          min-width: 0;
        }

        .attendance-stat-icon {
          width: 45px;
          height: 45px;
          border-radius: 12px;
          display: flex;
          align-items: center;
          justify-content: center;
          flex-shrink: 0;
        }

        .attendance-stat-icon.purple {
          background: #f0eaff;
          color: #7754bd;
        }

        .attendance-stat-icon.green {
          background: #e8f8ef;
          color: #21945b;
        }

        .attendance-stat-icon.orange {
          background: #fff2e5;
          color: #d78332;
        }

        .attendance-stat-icon.blue {
          background: #eaf2ff;
          color: #477ac7;
        }

        .attendance-stat span {
          display: block;
          font-size: 12px;
          color: #858b98;
          margin-bottom: 7px;
        }

        .attendance-stat strong {
          font-size: 21px;
        }

        .attendance-panel {
          background: white;
          border: 1px solid #edf0f4;
          border-radius: 14px;
          padding: 22px;
          margin-bottom: 22px;
        }

        .attendance-panel-title {
          display: flex;
          align-items: center;
          gap: 10px;
          margin-bottom: 20px;
        }

        .attendance-panel-title h2 {
          font-size: 17px;
          margin: 0;
        }

        .attendance-panel-title p {
          color: #858b98;
          font-size: 12px;
          margin: 5px 0 0;
        }

        .attendance-form {
          display: grid;
          grid-template-columns: 1fr 1fr;
          gap: 15px;
        }

        .attendance-field {
          display: flex;
          flex-direction: column;
          gap: 8px;
        }

        .attendance-field label {
          font-size: 13px;
          font-weight: 600;
        }

        .attendance-field input,
        .attendance-field select,
        .attendance-search input {
          width: 100%;
          border: 1px solid #e2e5eb;
          border-radius: 9px;
          padding: 11px 12px;
          outline: none;
          font-family: inherit;
          background: white;
          color: #252b38;
        }

        .attendance-field input:focus,
        .attendance-field select:focus,
        .attendance-search input:focus {
          border-color: #8061bd;
        }

        .attendance-date-input {
          direction: ltr;
          text-align: right;
          font-size: 15px;
          letter-spacing: 1px;
        }

        .attendance-date-help {
          color: #858b98;
          font-size: 11px;
        }

        .attendance-actions {
          display: flex;
          gap: 10px;
          flex-wrap: wrap;
          margin-top: 18px;
        }

        .attendance-action-btn {
          border: none;
          border-radius: 9px;
          padding: 11px 18px;
          display: flex;
          align-items: center;
          justify-content: center;
          gap: 8px;
          font-family: inherit;
          cursor: pointer;
          font-size: 13px;
        }

        .attendance-action-btn:disabled {
          opacity: .5;
          cursor: not-allowed;
        }

        .attendance-entry {
          background: #e8f8ef;
          color: #19834d;
        }

        .attendance-exit {
          background: #fff0eb;
          color: #cf5b42;
        }

        .attendance-fingerprint {
          background: #eee9ff;
          color: #7455b5;
        }

        .attendance-face {
          background: #eaf2ff;
          color: #477ac7;
        }

        .attendance-export {
          background: #263750;
          color: #f1d69c;
          border: 1px solid #c9a45c;
          font-weight: 700;
          box-shadow: 0 3px 10px rgba(23, 36, 58, .12);
        }

        .attendance-export:hover {
          background: #17243a;
        }

        .attendance-notice {
          padding: 12px 15px;
          border-radius: 9px;
          margin-bottom: 15px;
          font-size: 13px;
        }

        .attendance-notice.error {
          background: #fff0ef;
          color: #c0392b;
        }

        .attendance-notice.success {
          background: #eaf8ef;
          color: #21804d;
        }

        .attendance-table-tools {
          display: flex;
          justify-content: space-between;
          align-items: flex-end;
          gap: 12px;
          flex-wrap: wrap;
          margin-bottom: 18px;
        }

        .attendance-search {
          display: flex;
          align-items: center;
          gap: 8px;
          border: 1px solid #e2e5eb;
          padding: 0 10px;
          border-radius: 9px;
          flex: 1;
          max-width: 400px;
        }

        .attendance-search input {
          border: none;
          padding: 11px 4px;
        }

        .attendance-filter {
          border: 1px solid #e2e5eb;
          border-radius: 9px;
          padding: 10px;
          background: white;
          font-family: inherit;
        }

        .attendance-table-wrapper {
          width: 100%;
          overflow-x: auto;
        }

        .attendance-table {
          width: 100%;
          border-collapse: collapse;
          min-width: 650px;
          text-align: right;
        }

        .attendance-table th {
          background: #f8f8fb;
          color: #777f8d;
          font-size: 12px;
          font-weight: 600;
          padding: 14px 12px;
          white-space: nowrap;
        }

        .attendance-table td {
          border-bottom: 1px solid #f0f1f4;
          padding: 14px 12px;
          font-size: 13px;
          white-space: nowrap;
        }

        .attendance-badge {
          display: inline-block;
          border-radius: 20px;
          padding: 5px 11px;
          font-size: 11px;
        }

        .attendance-badge.entry {
          color: #19834d;
          background: #e8f8ef;
        }

        .attendance-badge.exit {
          color: #cf5b42;
          background: #fff0eb;
        }

        .attendance-empty {
          text-align: center;
          padding: 35px !important;
          color: #9298a3;
        }

        .attendance-device-note {
          font-size: 12px;
          color: #8b8f99;
          margin-top: 13px;
          line-height: 1.9;
        }

        @media(max-width: 1000px) {
          .attendance-stats {
            grid-template-columns: repeat(2, 1fr);
          }
        }

        @media(max-width: 600px) {
          .attendance-stats {
            grid-template-columns: 1fr 1fr;
            gap: 9px;
          }

          .attendance-stat {
            padding: 12px;
            gap: 8px;
          }

          .attendance-stat-icon {
            width: 35px;
            height: 35px;
          }

          .attendance-stat strong {
            font-size: 17px;
          }

          .attendance-stat span {
            font-size: 10px;
          }

          .attendance-form {
            grid-template-columns: 1fr;
          }

          .attendance-panel {
            padding: 15px;
          }

          .attendance-heading h1 {
            font-size: 20px;
          }

          .attendance-action-btn {
            flex: 1;
          }

          .attendance-search {
            max-width: 100%;
          }
        }
      `}</style>

      {/* عنوان صفحه */}
      <div className="attendance-heading">
        <div>
          <h1>مدیریت حضور و غیاب</h1>
          <p>ثبت و بررسی ورود و خروج اعضای باشگاه</p>
        </div>

        <button
          className="attendance-refresh"
          onClick={() => loadData()}
          disabled={loading}
        >
          <RefreshCw size={16} />
          بروزرسانی اطلاعات
        </button>
      </div>

      {/* پیام‌ها */}
      {error && (
        <div className="attendance-notice error">
          <AlertCircle size={16} />
          {' '}{error}
        </div>
      )}

      {success && (
        <div className="attendance-notice success">
          <CheckCircle2 size={16} />
          {' '}{success}
        </div>
      )}

      {/* کارت‌های آمار */}
      <div className="attendance-stats">

        <div className="attendance-stat">
          <div className="attendance-stat-icon purple">
            <UsersRound size={22} />
          </div>
          <div>
            <span>تعداد کل اعضا</span>
            <strong>{formatNumber(totalMembers)}</strong>
          </div>
        </div>

        <div className="attendance-stat">
          <div className="attendance-stat-icon green">
            <LogIn size={22} />
          </div>
          <div>
            <span>تعداد ورود</span>
            <strong>{formatNumber(totalEntries)}</strong>
          </div>
        </div>

        <div className="attendance-stat">
          <div className="attendance-stat-icon orange">
            <LogOut size={22} />
          </div>
          <div>
            <span>تعداد خروج</span>
            <strong>{formatNumber(totalExits)}</strong>
          </div>
        </div>

        <div className="attendance-stat">
          <div className="attendance-stat-icon blue">
            <Activity size={22} />
          </div>
          <div>
            <span>افراد حاضر</span>
            <strong>{formatNumber(currentlyInside)}</strong>
          </div>
        </div>

      </div>

      {/* بخش ثبت تردد */}
      <section className="attendance-panel">

        <div className="attendance-panel-title">
          <ClipboardCheck size={21} />
          <div>
            <h2>ثبت تردد عضو</h2>
            <p>ثبت دستی ورود و خروج یا شبیه‌سازی دستگاه</p>
          </div>
        </div>

        <div className="attendance-form">

          <div className="attendance-field">
            <label>انتخاب عضو باشگاه</label>

            <select
              value={selectedMember}
              onChange={e => setSelectedMember(e.target.value)}
            >
              <option value="">یک عضو انتخاب کنید</option>

              {members.map(member => (
                <option
                  key={getMemberId(member)}
                  value={getMemberId(member)}
                >
                  {getMemberName(member)}
                </option>
              ))}
            </select>
          </div>

          <div className="attendance-field">
            <label>نوع تردد برای شبیه‌ساز</label>

            <select
              value={selectedAction}
              onChange={e => setSelectedAction(e.target.value)}
            >
              <option value="ورود">ورود</option>
              <option value="خروج">خروج</option>
            </select>
          </div>

        </div>

        <div className="attendance-actions">

          <button
            className="attendance-action-btn attendance-entry"
            disabled={saving}
            onClick={() => registerEvent('ورود', 'manual')}
          >
            <LogIn size={17} />
            ثبت ورود
          </button>

          <button
            className="attendance-action-btn attendance-exit"
            disabled={saving}
            onClick={() => registerEvent('خروج', 'manual')}
          >
            <LogOut size={17} />
            ثبت خروج
          </button>

        </div>

        <div className="attendance-device-note">
          <strong>شبیه‌سازی دستگاه‌های حضور و غیاب</strong>
          <br />
          در حال حاضر عملکرد دستگاه اثر انگشت و تشخیص چهره به‌صورت
          آزمایشی شبیه‌سازی می‌شود. اتصال واقعی به سخت‌افزار نیازمند
          راه‌اندازی دستگاه و ارتباط نرم‌افزاری آن است.
        </div>

        <div className="attendance-actions">

          <button
            className="attendance-action-btn attendance-fingerprint"
            disabled={saving}
            onClick={() => simulateDevice('fingerprint')}
          >
            <Fingerprint size={18} />
            شبیه‌سازی اثر انگشت
          </button>

          <button
            className="attendance-action-btn attendance-face"
            disabled={saving}
            onClick={() => simulateDevice('face')}
          >
            <Camera size={18} />
            شبیه‌سازی تشخیص چهره
          </button>

        </div>

      </section>

      {/* بخش سوابق تردد */}
      <section className="attendance-panel">

        <div className="attendance-panel-title">
          <CalendarDays size={21} />
          <div>
            <h2>سوابق تردد</h2>
            <p>مشاهده فهرست ورود و خروج اعضا بر اساس تاریخ شمسی</p>
          </div>
        </div>

        <div className="attendance-table-tools">

          <div className="attendance-field">
            <label>انتخاب تاریخ شمسی</label>

            <input
              className="attendance-date-input"
              type="text"
              inputMode="numeric"
              placeholder="۱۴۰۵/۰۸/۲۰"
              value={selectedDate}
              onChange={e => handleDateChange(e.target.value)}
              onBlur={handleDateBlur}
            />

            <span className="attendance-date-help">
              تاریخ را به شکل سال/ماه/روز وارد کن.
            </span>
          </div>

          <div className="attendance-search">
            <Search size={18} />

            <input
              type="text"
              placeholder="جست‌وجوی نام یا شماره عضو..."
              value={search}
              onChange={e => setSearch(e.target.value)}
            />
          </div>

          <select
            className="attendance-filter"
            value={actionFilter}
            onChange={e => setActionFilter(e.target.value)}
          >
            <option value="all">همه ترددها</option>
            <option value="ورود">فقط ورود</option>
            <option value="خروج">فقط خروج</option>
          </select>

          <button
            className="attendance-action-btn attendance-export"
            onClick={exportToExcel}
            disabled={loading || filteredRecords.length === 0}
            title="دریافت گزارش اکسل"
          >
            <FileSpreadsheet size={18} />
            دریافت گزارش اکسل
          </button>

        </div>

        <div className="attendance-table-wrapper">

          <table className="attendance-table">

            <thead>
              <tr>
                <th>ردیف</th>
                <th>نام عضو</th>
                <th>تاریخ شمسی</th>
                <th>ساعت</th>
                <th>نوع تردد</th>
                <th>دستگاه ثبت‌کننده</th>
              </tr>
            </thead>

            <tbody>

              {loading ? (
                <tr>
                  <td colSpan="6" className="attendance-empty">
                    در حال دریافت اطلاعات...
                  </td>
                </tr>
              ) : filteredRecords.length > 0 ? (

                filteredRecords.map((record, index) => {
                  const action = getActionLabel(
                    record.action_type || record.ActionType
                  )

                  const name =
                    record.member_name ||
                    record.MemberName ||
                    record.full_name ||
                    record.FullName ||
                    'عضو باشگاه'

                  const date =
                    record.attendance_date ||
                    record.AttendanceDate ||
                    record.date

                  const time =
                    record.attendance_time ||
                    record.AttendanceTime ||
                    record.time

                  const device =
                    record.device_type ||
                    record.DeviceType

                  return (
                    <tr
                      key={
                        record.attendance_id ||
                        record.Attendance_ID ||
                        `${record.member_id}-${date}-${time}-${index}`
                      }
                    >
                      <td>{formatNumber(index + 1)}</td>
                      <td>{name}</td>
                      <td>{formatDate(date)}</td>
                      <td>
                        <Clock3
                          size={14}
                          style={{
                            display: 'inline',
                            verticalAlign: 'middle',
                            marginLeft: 5
                          }}
                        />
                        {formatTime(time)}
                      </td>
                      <td>
                        <span
                          className={`attendance-badge ${
                            action === 'ورود' ? 'entry' : 'exit'
                          }`}
                        >
                          {action}
                        </span>
                      </td>
                      <td>{getDeviceLabel(device)}</td>
                    </tr>
                  )
                })

              ) : (

                <tr>
                  <td colSpan="6" className="attendance-empty">
                    برای تاریخ و فیلتر انتخاب‌شده رکوردی وجود ندارد.
                  </td>
                </tr>

              )}

            </tbody>

          </table>

        </div>

      </section>

    </div>
  )
}
