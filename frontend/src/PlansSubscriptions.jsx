
import { useEffect, useMemo, useState } from "react";
import {
  Plus,
  Pencil,
  Power,
  RefreshCw,
  X,
  Save,
  CalendarDays,
  Search,
  Ban,
  Eye,
} from "lucide-react";
import DatePicker from "react-multi-date-picker";
import DateObject from "react-date-object";
import persian from "react-date-object/calendars/persian";
import persian_fa from "react-date-object/locales/persian_fa";
import gregorian from "react-date-object/calendars/gregorian";
import gregorian_en from "react-date-object/locales/gregorian_en";

const API_URL = import.meta.env.VITE_API_URL || "http://127.0.0.1:8000";

const emptyPlanForm = {
  plan_name: "",
  membership_type: "normal",
  duration_days: 30,
  price: "",
  description: "",
};

const todayISO = () => {
  const now = new Date();
  const localDate = new Date(now.getTime() - now.getTimezoneOffset() * 60000);
  return localDate.toISOString().slice(0, 10);
};

// تاریخ‌های API و دیتابیس میلادی و با قالب YYYY-MM-DD هستند.
function parseGregorianDate(value) {
  if (!value) return null;

  const match = String(value)
    .trim()
    .slice(0, 10)
    .match(/^(\d{4})-(\d{2})-(\d{2})$/);

  if (!match) return null;

  const year = Number(match[1]);
  const month = Number(match[2]);
  const day = Number(match[3]);

  try {
    const date = new DateObject({
      year,
      month,
      day,
      calendar: gregorian,
      locale: gregorian_en,
    });

    if (
      date.year !== year ||
      date.month.number !== month ||
      date.day !== day
    ) {
      return null;
    }

    return date;
  } catch {
    return null;
  }
}

function formatPersianDate(value) {
  const date = parseGregorianDate(value);
  return date
    ? date.convert(persian, persian_fa).format("YYYY/MM/DD")
    : "—";
}

function toGregorianDate(value) {
  if (!value) return "";

  try {
    return value.convert(gregorian, gregorian_en).format("YYYY-MM-DD");
  } catch {
    return "";
  }
}

function PersianDateInput({
  value,
  onChange,
  placeholder = "انتخاب تاریخ",
}) {
  const selectedDate =
    parseGregorianDate(value)?.convert(persian, persian_fa) || null;

  return (
    <DatePicker
      value={selectedDate}
      onChange={(date) => onChange(date ? toGregorianDate(date) : "")}
      calendar={persian}
      locale={persian_fa}
      calendarPosition="bottom-right"
      format="YYYY/MM/DD"
      placeholder={placeholder}
      editable={false}
      inputClass="persian-date-input"
    />
  );
}

function calculateEndDate(startDate, durationDays) {
  if (!startDate || !durationDays) return "";

  const date = new Date(`${startDate}T00:00:00Z`);

  if (Number.isNaN(date.getTime())) return "";

  date.setUTCDate(date.getUTCDate() + Number(durationDays) - 1);

  return date.toISOString().slice(0, 10);
}

// یک روز به تاریخ میلادی API اضافه می‌کند.
function addOneDayISO(value) {
  if (!value) return todayISO();

  const date = new Date(`${String(value).slice(0, 10)}T00:00:00Z`);

  if (Number.isNaN(date.getTime())) return todayISO();

  date.setUTCDate(date.getUTCDate() + 1);

  return date.toISOString().slice(0, 10);
}

// تاریخ پیشنهادی اشتراک جدید.
function getSuggestedSubscriptionDate(items, memberId) {
  const today = todayISO();

  const futureEndDates = (items || [])
    .filter(
      (item) =>
        Number(item.member_id) === Number(memberId) &&
        (item.status === "active" || item.status === "upcoming") &&
        item.end_date &&
        String(item.end_date).slice(0, 10) >= today
    )
    .map((item) => String(item.end_date).slice(0, 10))
    .sort();

  if (!futureEndDates.length) return today;

  return addOneDayISO(futureEndDates[futureEndDates.length - 1]);
}

function formatNumber(value) {
  return Number(value || 0).toLocaleString("fa-IR");
}

function formatPrice(value) {
  return `${formatNumber(value)} تومان`;
}

function statusLabel(status) {
  return (
    {
      active: "فعال",
      expired: "منقضی‌شده",
      cancelled: "لغوشده",
      upcoming: "شروع‌نشده",
    }[status] || status || "نامشخص"
  );
}

function paymentStatusLabel(status) {
  return (
    {
      unpaid: "پرداخت‌نشده",
      partial: "پرداخت ناقص",
      paid: "تسویه‌شده",
      overpaid: "پرداخت بیشتر از مبلغ",
    }[status] || "نامشخص"
  );
}

function paymentMethodLabel(method) {
  return (
    {
      cash: "نقدی",
      card: "کارت‌خوان",
      bank_transfer: "کارت‌به‌کارت / واریز بانکی",
    }[method] || method || "—"
  );
}

export default function PlansSubscriptions({ accessToken }) {
  const [plans, setPlans] = useState([]);
  const [members, setMembers] = useState([]);
  const [subscriptions, setSubscriptions] = useState([]);

  const [loading, setLoading] = useState(true);
  const [saving, setSaving] = useState(false);
  const [error, setError] = useState("");
  const [success, setSuccess] = useState("");

  const [modalOpen, setModalOpen] = useState(false);
  const [editingPlan, setEditingPlan] = useState(null);
  const [planForm, setPlanForm] = useState(emptyPlanForm);

  const [subscriptionModalOpen, setSubscriptionModalOpen] = useState(false);

  const [subscriptionForm, setSubscriptionForm] = useState({
    member_id: "",
    plan_id: "",
    start_date: todayISO(),
    price: "",
    payment_mode: "none",
    initial_payment_amount: "",
    initial_payment_method: "cash",
    initial_payment_date: todayISO(),
    initial_payment_description: "",
  });

  const [subscriptionSearch, setSubscriptionSearch] = useState("");
  const [statusFilter, setStatusFilter] = useState("all");
  const [paymentFilter, setPaymentFilter] = useState("all");

  const [cancelTarget, setCancelTarget] = useState(null);
  const [cancelReason, setCancelReason] = useState("");

  // جزئیات مالی و تاریخچه پرداخت اشتراک
  const [detailTarget, setDetailTarget] = useState(null);
  const [detailBalance, setDetailBalance] = useState(null);
  const [paymentHistory, setPaymentHistory] = useState([]);
  const [detailLoading, setDetailLoading] = useState(false);
  const [paymentModalOpen, setPaymentModalOpen] = useState(false);
  const [paymentForm, setPaymentForm] = useState({
    amount: "",
    payment_method: "cash",
    payment_date: todayISO(),
    description: "",
  });

  async function request(path, options = {}) {
    const response = await fetch(`${API_URL}${path}`, {
      ...options,
      headers: {
        "Content-Type": "application/json",
        Authorization: `Bearer ${accessToken}`,
        ...options.headers,
      },
    });

    const data = await response.json().catch(() => ({}));

    if (!response.ok) {
      let message = data.detail || "انجام عملیات با خطا مواجه شد.";

      if (Array.isArray(message)) {
        message = message
          .map((item) => item.msg || "اطلاعات نامعتبر است.")
          .join("، ");
      }

      throw new Error(
        typeof message === "string"
          ? message
          : "اطلاعات ارسالی معتبر نیست."
      );
    }

    return data;
  }

  async function loadAll(showLoader = true) {
    if (showLoader) setLoading(true);

    setError("");

    try {
      const [planData, memberData, subscriptionData] = await Promise.all([
        request("/api/plans/?include_inactive=true"),
        request("/api/members/?skip=0&limit=100"),
        request("/api/subscriptions/?skip=0&limit=100"),
      ]);

      setPlans(planData.plans || []);
      setMembers(memberData.members || []);
      setSubscriptions(subscriptionData.subscriptions || []);
    } catch (err) {
      setError(err.message);
    } finally {
      if (showLoader) setLoading(false);
    }
  }

  useEffect(() => {
    if (accessToken) loadAll();
  }, [accessToken]);

  // ------------------------------
  // مدیریت طرح‌ها
  // ------------------------------

  function openCreatePlan() {
    setEditingPlan(null);
    setPlanForm(emptyPlanForm);
    setModalOpen(true);
  }

  function openEditPlan(plan) {
    setEditingPlan(plan);

    setPlanForm({
      plan_name: plan.plan_name || "",
      membership_type: plan.membership_type || "normal",
      duration_days: plan.duration_days || 30,
      price: plan.price ?? "",
      description: plan.description || "",
    });

    setModalOpen(true);
  }

  function updatePlanField(field, value) {
    setPlanForm((previous) => ({
      ...previous,
      [field]: value,
    }));
  }

  async function savePlan(event) {
    event.preventDefault();

    setSaving(true);
    setError("");
    setSuccess("");

    const payload = {
      plan_name: planForm.plan_name.trim(),
      membership_type: planForm.membership_type,
      duration_days: Number(planForm.duration_days),
      price: Number(planForm.price),
      description: planForm.description.trim(),
    };

    try {
      if (editingPlan) {
        await request(`/api/plans/${editingPlan.plan_id}`, {
          method: "PUT",
          body: JSON.stringify(payload),
        });
      } else {
        await request("/api/plans/", {
          method: "POST",
          body: JSON.stringify(payload),
        });
      }

      setModalOpen(false);

      setSuccess(
        editingPlan
          ? "طرح عضویت ویرایش شد."
          : "طرح عضویت ثبت شد."
      );

      await loadAll(false);
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  }

  async function deactivatePlan(plan) {
    if (
      !window.confirm(
        `آیا از غیرفعال کردن طرح «${plan.plan_name}» مطمئن هستید؟`
      )
    ) {
      return;
    }

    try {
      await request(`/api/plans/${plan.plan_id}/deactivate`, {
        method: "PATCH",
      });

      setSuccess("طرح عضویت غیرفعال شد.");

      await loadAll(false);
    } catch (err) {
      setError(err.message);
    }
  }

  // ------------------------------
  // ثبت اشتراک
  // ------------------------------

  function openSubscriptionCreate() {
    const firstActivePlan = plans.find((plan) => plan.is_active);

    setSubscriptionForm({
      member_id: "",
      plan_id: firstActivePlan
        ? String(firstActivePlan.plan_id)
        : "",
      start_date: todayISO(),
      price: firstActivePlan
        ? String(firstActivePlan.price ?? 0)
        : "",
      payment_mode: "none",
      initial_payment_amount: "",
      initial_payment_method: "cash",
      initial_payment_date: todayISO(),
      initial_payment_description: "",
    });

    setSubscriptionModalOpen(true);
  }

  async function updateSubscriptionField(field, value) {
    if (field === "member_id") {
      const selectedMemberId = String(value || "");

      setSubscriptionForm((previous) => ({
        ...previous,
        member_id: selectedMemberId,
        start_date: todayISO(),
      }));

      if (!selectedMemberId) return;

      try {
        const data = await request(
          `/api/subscriptions/?member_id=${encodeURIComponent(
            selectedMemberId
          )}&skip=0&limit=100`
        );

        const suggestedDate = getSuggestedSubscriptionDate(
          data.subscriptions || [],
          selectedMemberId
        );

        setSubscriptionForm((previous) =>
          previous.member_id === selectedMemberId
            ? { ...previous, start_date: suggestedDate }
            : previous
        );
      } catch (err) {
        const fallbackDate = getSuggestedSubscriptionDate(
          subscriptions,
          selectedMemberId
        );

        setSubscriptionForm((previous) =>
          previous.member_id === selectedMemberId
            ? { ...previous, start_date: fallbackDate }
            : previous
        );

        setError(
          `دریافت سوابق اشتراک عضو ممکن نشد؛ تاریخ پیشنهادی از اطلاعات بارگذاری‌شده محاسبه شد. ${err.message}`
        );
      }

      return;
    }

    setSubscriptionForm((previous) => {
      const next = {
        ...previous,
        [field]: value,
      };

      if (field === "plan_id") {
        const selectedPlan = plans.find(
          (plan) => String(plan.plan_id) === String(value)
        );

        next.price = selectedPlan
          ? String(selectedPlan.price ?? 0)
          : "";

        if (next.payment_mode === "full") {
          next.initial_payment_amount = next.price;
        }
      }

      if (field === "price" && next.payment_mode === "full") {
        next.initial_payment_amount = value;
      }

      if (field === "payment_mode" && value === "full") {
        next.initial_payment_amount = next.price;
      }

      if (field === "payment_mode" && value === "none") {
        next.initial_payment_amount = "";
      }

      return next;
    });
  }

  const selectedPlan = plans.find(
    (plan) =>
      String(plan.plan_id) === String(subscriptionForm.plan_id)
  );

  const previewEndDate = calculateEndDate(
    subscriptionForm.start_date,
    selectedPlan?.duration_days
  );

  const finalPrice = Math.max(
    0,
    Number(subscriptionForm.price || 0)
  );

  const initialPaymentAmount =
    subscriptionForm.payment_mode === "full"
      ? finalPrice
      : subscriptionForm.payment_mode === "partial"
        ? Math.max(
            0,
            Number(subscriptionForm.initial_payment_amount || 0)
          )
        : 0;

  const remainingDebt = Math.max(
    0,
    finalPrice - initialPaymentAmount
  );

  async function saveSubscription(event) {
    event.preventDefault();

    if (
      !subscriptionForm.member_id ||
      !subscriptionForm.plan_id ||
      !subscriptionForm.start_date
    ) {
      setError("عضو، طرح و تاریخ شروع را انتخاب کنید.");
      return;
    }

    if (
      !Number.isFinite(finalPrice) ||
      !Number.isFinite(initialPaymentAmount)
    ) {
      setError("مبلغ واردشده معتبر نیست.");
      return;
    }

    if (subscriptionForm.payment_mode === "partial") {
      if (initialPaymentAmount <= 0) {
        setError("مبلغ پرداخت اولیه باید بیشتر از صفر باشد.");
        return;
      }

      if (initialPaymentAmount >= finalPrice) {
        setError(
          "برای پرداخت بخشی، مبلغ باید کمتر از مبلغ کل اشتراک باشد. برای تسویه کامل، گزینه پرداخت کامل را انتخاب کنید."
        );
        return;
      }
    }

    if (
      subscriptionForm.payment_mode !== "none" &&
      initialPaymentAmount > 0 &&
      !subscriptionForm.initial_payment_date
    ) {
      setError("تاریخ پرداخت را انتخاب کنید.");
      return;
    }

    setSaving(true);
    setError("");
    setSuccess("");

    try {
      await request("/api/subscriptions/", {
        method: "POST",
        body: JSON.stringify({
          member_id: Number(subscriptionForm.member_id),
          plan_id: Number(subscriptionForm.plan_id),
          start_date: subscriptionForm.start_date,
          price: finalPrice,

          initial_payment_amount: initialPaymentAmount,
          initial_payment_method:
            subscriptionForm.initial_payment_method,
          initial_payment_date:
            initialPaymentAmount > 0
              ? subscriptionForm.initial_payment_date
              : null,
          initial_payment_description:
            subscriptionForm.initial_payment_description.trim() ||
            null,
        }),
      });

      setSubscriptionModalOpen(false);

      if (initialPaymentAmount === 0) {
        setSuccess(
          `اشتراک ثبت شد. مبلغ ${formatNumber(
            finalPrice
          )} تومان به‌عنوان بدهی باقی ماند.`
        );
      } else if (initialPaymentAmount === finalPrice) {
        setSuccess("اشتراک با پرداخت کامل با موفقیت ثبت شد.");
      } else {
        setSuccess(
          `اشتراک ثبت شد. مبلغ پرداختی: ${formatNumber(
            initialPaymentAmount
          )} تومان`
        );
      }

      await loadAll(false);
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  }

  // ------------------------------
  // لغو اشتراک
  // ------------------------------

  async function cancelSubscription(event) {
    event.preventDefault();

    if (!cancelTarget) return;

    if (!cancelReason.trim()) {
      setError("لطفاً دلیل لغو اشتراک را وارد کنید.");
      return;
    }

    setSaving(true);
    setError("");

    try {
      await request(
        `/api/subscriptions/${cancelTarget.subscription_id}/cancel`,
        {
          method: "PATCH",
          body: JSON.stringify({
            reason: cancelReason.trim(),
          }),
        }
      );

      setCancelTarget(null);
      setCancelReason("");

      setSuccess("اشتراک با موفقیت لغو شد.");

      await loadAll(false);
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  }

  // ------------------------------
  // جزئیات مالی و ثبت قسط
  // ------------------------------

  async function openSubscriptionDetails(item) {
    setDetailTarget(item);
    setDetailBalance(null);
    setPaymentHistory([]);
    setDetailLoading(true);
    setError("");

    try {
      const [balanceData, historyData] = await Promise.all([
        request(`/api/payments/subscriptions/${item.subscription_id}/balance`),
        request(`/api/payments/subscriptions/${item.subscription_id}/history`),
      ]);

      setDetailBalance(balanceData);
      const historyItems = Array.isArray(historyData)
        ? historyData
        : historyData.payments || historyData.history || [];
      setPaymentHistory(historyItems);
    } catch (err) {
      setError(`دریافت جزئیات مالی اشتراک ناموفق بود: ${err.message}`);
    } finally {
      setDetailLoading(false);
    }
  }

  function openPaymentModal() {
    setPaymentForm({
      amount: "",
      payment_method: "cash",
      payment_date: todayISO(),
      description: "",
    });
    setPaymentModalOpen(true);
  }

  async function saveInstallment(event) {
    event.preventDefault();

    if (!detailTarget) return;

    const amount = Number(paymentForm.amount);
    const remaining = Number(
      detailBalance?.remaining_debt ?? detailTarget.remaining_debt ?? 0
    );

    if (!Number.isFinite(amount) || amount <= 0) {
      setError("مبلغ قسط باید بیشتر از صفر باشد.");
      return;
    }

    if (amount > remaining) {
      setError("مبلغ پرداختی نمی‌تواند بیشتر از مانده بدهی باشد.");
      return;
    }

    if (!paymentForm.payment_date) {
      setError("تاریخ پرداخت را انتخاب کنید.");
      return;
    }

    setSaving(true);
    setError("");

    try {
      await request("/api/payments/", {
        method: "POST",
        body: JSON.stringify({
          subscription_id: detailTarget.subscription_id,
          amount,
          payment_method: paymentForm.payment_method,
          payment_date: paymentForm.payment_date,
          description: paymentForm.description.trim() || null,
        }),
      });

      setPaymentModalOpen(false);
      setSuccess("پرداخت جدید با موفقیت ثبت شد.");

      await loadAll(false);
      const updatedItem = subscriptions.find(
        (item) => item.subscription_id === detailTarget.subscription_id
      );
      await openSubscriptionDetails(updatedItem || detailTarget);
    } catch (err) {
      setError(err.message);
    } finally {
      setSaving(false);
    }
  }

  // ------------------------------
  // فیلتر اشتراک‌ها
  // ------------------------------

  const filteredSubscriptions = useMemo(() => {
    const search = subscriptionSearch
      .trim()
      .toLocaleLowerCase("fa-IR");

    return subscriptions.filter((item) => {
      const matchesStatus =
        statusFilter === "all" ||
        item.status === statusFilter;

      const matchesPayment =
        paymentFilter === "all" ||
        item.payment_status === paymentFilter;

      const matchesSearch =
        !search ||
        String(item.member_name || "")
          .toLocaleLowerCase("fa-IR")
          .includes(search) ||
        String(item.plan_name || "")
          .toLocaleLowerCase("fa-IR")
          .includes(search) ||
        String(item.member_id || "").includes(search);

      return matchesStatus && matchesPayment && matchesSearch;
    });
  }, [subscriptions, statusFilter, paymentFilter, subscriptionSearch]);

  const activePlans = plans.filter((plan) => plan.is_active);

  const activeCount = subscriptions.filter(
    (item) => item.status === "active"
  ).length;

  const expiredCount = subscriptions.filter(
    (item) => item.status === "expired"
  ).length;

  const cancelledCount = subscriptions.filter(
    (item) => item.status === "cancelled"
  ).length;

  const debtBearingCount = subscriptions.filter(
    (item) => Number(item.remaining_debt || 0) > 0
  ).length;

  const totalOutstandingDebt = subscriptions.reduce(
    (sum, item) => sum + Number(item.remaining_debt || 0),
    0
  );

  const totalCollected = subscriptions.reduce(
    (sum, item) => sum + Number(item.total_paid || 0),
    0
  );

  if (!accessToken) {
    return (
      <div className="plans-page">
        توکن ورود مدیر در دسترس نیست.
      </div>
    );
  }

  return (
    <div className="plans-page" dir="rtl">
      <div className="plans-header">
        <div>
          <h2>مدیریت طرح‌ها و اشتراک‌ها</h2>
          <p>تعریف طرح‌های عضویت و مدیریت اشتراک اعضای باشگاه</p>
        </div>

        <div className="plans-actions">
          <button
            className="plans-refresh"
            onClick={() => loadAll()}
            disabled={loading}
          >
            <RefreshCw size={17} />
            به‌روزرسانی
          </button>

          <button className="plans-add" onClick={openCreatePlan}>
            <Plus size={18} />
            ثبت طرح جدید
          </button>
        </div>
      </div>

      {error && (
        <div className="plans-error" role="alert">
          {error}
          <button
            onClick={() => setError("")}
            aria-label="بستن پیام"
          >
            <X size={16} />
          </button>
        </div>
      )}

      {success && (
        <div className="plans-success" role="status">
          {success}
          <button
            onClick={() => setSuccess("")}
            aria-label="بستن پیام"
          >
            <X size={16} />
          </button>
        </div>
      )}

      {/* خلاصه طرح‌ها */}
      <div className="plans-summary">
        <div>
          <span>تعداد کل طرح‌ها</span>
          <strong>{formatNumber(plans.length)}</strong>
        </div>

        <div>
          <span>طرح‌های فعال</span>
          <strong>{formatNumber(activePlans.length)}</strong>
        </div>

        <div>
          <span>طرح‌های غیرفعال</span>
          <strong>
            {formatNumber(plans.length - activePlans.length)}
          </strong>
        </div>
      </div>

      {/* فهرست طرح‌ها */}
      <div className="plans-table-container">
        <h3>فهرست طرح‌های عضویت</h3>

        {loading ? (
          <p className="plans-message">در حال دریافت اطلاعات...</p>
        ) : plans.length === 0 ? (
          <p className="plans-message">
            هنوز طرحی ثبت نشده است.
          </p>
        ) : (
          <div className="plans-table-scroll">
            <table className="plans-table">
              <thead>
                <tr>
                  <th>نام طرح</th>
                  <th>نوع عضویت</th>
                  <th>مدت اعتبار</th>
                  <th>مبلغ کل (تومان)</th>
                  <th>پرداخت‌شده</th>
                  <th>مانده بدهی</th>
                  <th>وضعیت اشتراک</th>
                  <th>وضعیت تسویه</th>
                  <th>عملیات</th>
                </tr>
              </thead>

              <tbody>
                {plans.map((plan) => (
                  <tr key={plan.plan_id}>
                    <td>{plan.plan_name}</td>
                    <td>
                      {plan.membership_type === "normal"
                        ? "عادی"
                        : "ویژه"}
                    </td>
                    <td>
                      {formatNumber(plan.duration_days)} روز
                    </td>
                    <td>{formatNumber(plan.price)}</td>
                    <td>
                      <span
                        className={
                          plan.is_active
                            ? "plan-status active"
                            : "plan-status inactive"
                        }
                      >
                        {plan.is_active ? "فعال" : "غیرفعال"}
                      </span>
                    </td>
                    <td>
                      <div className="plan-row-actions">
                        <button
                          className="plan-edit"
                          onClick={() => openEditPlan(plan)}
                          title="ویرایش"
                          aria-label="ویرایش طرح"
                        >
                          <Pencil size={17} />
                        </button>

                        {plan.is_active && (
                          <button
                            className="plan-deactivate"
                            onClick={() => deactivatePlan(plan)}
                            title="غیرفعال‌سازی"
                            aria-label="غیرفعال‌سازی طرح"
                          >
                            <Power size={17} />
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}
      </div>

      {/* خلاصه اشتراک‌ها */}
      <div className="plans-summary subscription-summary">
        <div>
          <span>کل اشتراک‌ها</span>
          <strong>{formatNumber(subscriptions.length)}</strong>
        </div>

        <div>
          <span>اشتراک فعال</span>
          <strong>{formatNumber(activeCount)}</strong>
        </div>

        <div>
          <span>اشتراک منقضی</span>
          <strong>{formatNumber(expiredCount)}</strong>
        </div>

        <div>
          <span>اشتراک لغوشده</span>
          <strong>{formatNumber(cancelledCount)}</strong>
        </div>
        <div>
          <span>اشتراک دارای بدهی</span>
          <strong>{formatNumber(debtBearingCount)}</strong>
        </div>
        <div>
          <span>مجموع پرداختی‌ها (تومان)</span>
          <strong>{formatNumber(totalCollected)}</strong>
        </div>
        <div>
          <span>مجموع بدهی‌ها (تومان)</span>
          <strong>{formatNumber(totalOutstandingDebt)}</strong>
        </div>
      </div>

      {/* مدیریت اشتراک اعضا */}
      <div className="plans-table-container subscriptions-container">
        <div className="subscriptions-heading">
          <div>
            <h3>مدیریت اشتراک اعضا</h3>
            <p>ثبت، مشاهده و لغو اشتراک‌های اعضا</p>
          </div>

          <button
            className="plans-add"
            onClick={openSubscriptionCreate}
            disabled={!members.length || !activePlans.length}
          >
            <Plus size={18} />
            ثبت اشتراک جدید
          </button>
        </div>

        <div className="subscriptions-toolbar">
          <div className="subscription-search">
            <Search size={18} />
            <input
              value={subscriptionSearch}
              onChange={(e) => setSubscriptionSearch(e.target.value)}
              placeholder="جست‌وجوی نام عضو، طرح یا شناسه..."
            />
          </div>

          <select
            value={statusFilter}
            onChange={(e) => setStatusFilter(e.target.value)}
            aria-label="فیلتر وضعیت اشتراک"
          >
            <option value="all">همه وضعیت‌ها</option>
            <option value="active">فعال</option>
            <option value="upcoming">شروع‌نشده</option>
            <option value="expired">منقضی‌شده</option>
            <option value="cancelled">لغوشده</option>
          </select>
          <select
            value={paymentFilter}
            onChange={(e) => setPaymentFilter(e.target.value)}
            aria-label="فیلتر وضعیت تسویه"
          >
            <option value="all">همه وضعیت‌های تسویه</option>
            <option value="unpaid">پرداخت‌نشده</option>
            <option value="partial">پرداخت ناقص</option>
            <option value="paid">تسویه‌شده</option>
            <option value="overpaid">پرداخت بیشتر از مبلغ</option>
          </select>
        </div>

        {loading ? (
          <p className="plans-message">
            در حال دریافت اشتراک‌ها...
          </p>
        ) : filteredSubscriptions.length === 0 ? (
          <p className="plans-message">
            اشتراکی مطابق فیلتر انتخاب‌شده وجود ندارد.
          </p>
        ) : (
          <div className="plans-table-scroll">
            <table className="plans-table subscriptions-table">
              <thead>
                <tr>
                  <th>شناسه</th>
                  <th>نام عضو</th>
                  <th>طرح</th>
                  <th>تاریخ شروع</th>
                  <th>تاریخ پایان</th>
                  <th>مبلغ کل (تومان)</th>
                  <th>پرداخت‌شده</th>
                  <th>مانده بدهی</th>
                  <th>وضعیت اشتراک</th>
                  <th>وضعیت تسویه</th>
                  <th>عملیات</th>
                </tr>
              </thead>

              <tbody>
                {filteredSubscriptions.map((item) => (
                  <tr key={item.subscription_id}>
                    <td>
                      {formatNumber(item.subscription_id)}
                    </td>
                    <td>
                      {item.member_name ||
                        `عضو ${formatNumber(item.member_id)}`}
                    </td>
                    <td>{item.plan_name || "—"}</td>
                    <td>{formatPersianDate(item.start_date)}</td>
                    <td>{formatPersianDate(item.end_date)}</td>
                    <td>{formatNumber(item.total_price ?? item.price)}</td>
                    <td>{formatNumber(item.total_paid)}</td>
                    <td>
                      <strong style={{ color: Number(item.remaining_debt || 0) > 0 ? "#c0392b" : "#16834a" }}>
                        {Number(item.remaining_debt || 0) === 0
                          ? "۰ تومان"
                          : formatNumber(item.remaining_debt)}
                      </strong>
                    </td>
                    <td>
                      <span
                        className={`plan-status ${
                          item.status === "active"
                            ? "active"
                            : "inactive"
                        }`}
                      >
                        {statusLabel(item.status)}
                      </span>
                    </td>
                    <td>
                      <span
                        className={`plan-status ${
                          item.payment_status === "paid"
                            ? "active"
                            : "inactive"
                        }`}
                      >
                        {paymentStatusLabel(item.payment_status)}
                      </span>
                    </td>
                    <td>
                      <div className="plan-row-actions">
                        <button
                          className="plan-edit"
                          title="مشاهده جزئیات و پرداخت‌ها"
                          aria-label="مشاهده جزئیات اشتراک"
                          onClick={() => openSubscriptionDetails(item)}
                        >
                          <Eye size={17} />
                        </button>
                        {item.status !== "cancelled" && (
                          <button
                            className="plan-deactivate"
                            title="لغو اشتراک"
                            aria-label="لغو اشتراک"
                            onClick={() => {
                              setCancelTarget(item);
                              setCancelReason("");
                            }}
                          >
                            <Ban size={17} />
                          </button>
                        )}
                      </div>
                    </td>
                  </tr>
                ))}
              </tbody>
            </table>
          </div>
        )}

        <p className="plans-message">
          پرداخت‌های اولیه هنگام ثبت اشتراک در سوابق مالی ثبت می‌شوند.
        </p>
      </div>

      {/* فرم ثبت و ویرایش طرح */}
      {modalOpen && (
        <div
          className="plans-modal-overlay"
          onClick={() => setModalOpen(false)}
        >
          <div
            className="plans-modal"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="plans-modal-header">
              <h3>
                {editingPlan
                  ? "ویرایش طرح عضویت"
                  : "ثبت طرح جدید"}
              </h3>

              <button
                type="button"
                onClick={() => setModalOpen(false)}
                aria-label="بستن"
              >
                <X size={20} />
              </button>
            </div>

            <form onSubmit={savePlan}>
              <label>نام طرح</label>
              <input
                value={planForm.plan_name}
                onChange={(e) =>
                  updatePlanField("plan_name", e.target.value)
                }
                placeholder="مثلاً طرح یک‌ماهه"
                required
                maxLength={100}
              />

              <label>نوع عضویت</label>
              <select
                value={planForm.membership_type}
                onChange={(e) =>
                  updatePlanField("membership_type", e.target.value)
                }
              >
                <option value="normal">عادی</option>
                <option value="special">ویژه</option>
              </select>

              <label>مدت اعتبار (روز)</label>
              <input
                type="number"
                min="1"
                value={planForm.duration_days}
                onChange={(e) =>
                  updatePlanField("duration_days", e.target.value)
                }
                required
              />

              <label>مبلغ (تومان)</label>
              <input
                type="number"
                min="0"
                value={planForm.price}
                onChange={(e) =>
                  updatePlanField("price", e.target.value)
                }
                required
              />

              <label>توضیحات</label>
              <textarea
                value={planForm.description}
                onChange={(e) =>
                  updatePlanField("description", e.target.value)
                }
                placeholder="توضیحات مربوط به طرح..."
                rows={3}
              />

              <div className="plans-modal-actions">
                <button
                  type="button"
                  onClick={() => setModalOpen(false)}
                >
                  انصراف
                </button>

                <button type="submit" disabled={saving}>
                  <Save size={17} />
                  {saving ? "در حال ذخیره..." : "ذخیره اطلاعات"}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* فرم ثبت اشتراک همراه پرداخت */}
      {subscriptionModalOpen && (
        <div
          className="plans-modal-overlay"
          onClick={() => setSubscriptionModalOpen(false)}
        >
          <div
            className="plans-modal subscription-modal"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="plans-modal-header">
              <h3>ثبت اشتراک جدید</h3>

              <button
                type="button"
                onClick={() => setSubscriptionModalOpen(false)}
                aria-label="بستن"
              >
                <X size={20} />
              </button>
            </div>

            <form onSubmit={saveSubscription}>
              <label>انتخاب عضو</label>

              <select
                value={subscriptionForm.member_id}
                onChange={(e) =>
                  updateSubscriptionField("member_id", e.target.value)
                }
                required
              >
                <option value="">ابتدا عضو را انتخاب کنید</option>

                {members.map((member) => (
                  <option
                    key={member.member_id}
                    value={member.member_id}
                  >
                    {member.first_name ||
                      member.FirstName ||
                      `عضو ${member.member_id}`}{" "}
                    (کد {formatNumber(member.member_id)})
                  </option>
                ))}
              </select>

              <label>طرح عضویت</label>

              <select
                value={subscriptionForm.plan_id}
                onChange={(e) =>
                  updateSubscriptionField("plan_id", e.target.value)
                }
                required
              >
                <option value="">انتخاب طرح</option>

                {activePlans.map((plan) => (
                  <option
                    key={plan.plan_id}
                    value={plan.plan_id}
                  >
                    {plan.plan_name} -{" "}
                    {formatNumber(plan.duration_days)} روز
                  </option>
                ))}
              </select>

              <label>تاریخ شروع اشتراک (شمسی)</label>

              <div className="subscription-date-field">
                <CalendarDays size={18} />

                <PersianDateInput
                  value={subscriptionForm.start_date}
                  onChange={(value) =>
                    updateSubscriptionField("start_date", value)
                  }
                />
              </div>

              <p className="plans-message">
                تاریخ شروع به‌صورت پیشنهادی، یک روز بعد از پایان
                آخرین اشتراک فعال یا شروع‌نشده عضو تنظیم می‌شود؛
                در صورت نیاز می‌توانید آن را تغییر دهید.
              </p>

              <label>تاریخ پایان محاسبه‌شده</label>

              <div className="subscription-date-preview">
                {previewEndDate
                  ? formatPersianDate(previewEndDate)
                  : "ابتدا طرح و تاریخ شروع را انتخاب کنید"}
              </div>

              <label>مبلغ نهایی اشتراک (تومان)</label>

              <input
                type="number"
                min="0"
                value={subscriptionForm.price}
                onChange={(e) =>
                  updateSubscriptionField("price", e.target.value)
                }
                required
              />

              {/* وضعیت پرداخت */}
              <div className="payment-section">
                <h4>وضعیت پرداخت اولیه</h4>

                <p className="plans-message">
                  مشخص کنید عضو هنگام ثبت اشتراک چه مبلغی پرداخت می‌کند.
                </p>

                <label className="payment-option">
                  <input
                    type="radio"
                    name="payment_mode"
                    value="none"
                    checked={subscriptionForm.payment_mode === "none"}
                    onChange={(e) =>
                      updateSubscriptionField(
                        "payment_mode",
                        e.target.value
                      )
                    }
                  />

                  <span>
                    <strong>بدون پرداخت</strong>
                    <small>
                      کل مبلغ اشتراک به‌عنوان بدهی ثبت می‌شود.
                    </small>
                  </span>
                </label>

                <label className="payment-option">
                  <input
                    type="radio"
                    name="payment_mode"
                    value="full"
                    checked={subscriptionForm.payment_mode === "full"}
                    onChange={(e) =>
                      updateSubscriptionField(
                        "payment_mode",
                        e.target.value
                      )
                    }
                  />

                  <span>
                    <strong>پرداخت کامل</strong>
                    <small>
                      کل مبلغ اشتراک همان لحظه پرداخت می‌شود.
                    </small>
                  </span>
                </label>

                <label className="payment-option">
                  <input
                    type="radio"
                    name="payment_mode"
                    value="partial"
                    checked={subscriptionForm.payment_mode === "partial"}
                    onChange={(e) =>
                      updateSubscriptionField(
                        "payment_mode",
                        e.target.value
                      )
                    }
                  />

                  <span>
                    <strong>پرداخت بخشی</strong>
                    <small>
                      عضو بخشی از مبلغ را پرداخت می‌کند.
                    </small>
                  </span>
                </label>

                {subscriptionForm.payment_mode === "partial" && (
                  <>
                    <label>مبلغ پرداخت اولیه (تومان)</label>

                    <input
                      type="number"
                      min="1"
                      max={Math.max(0, finalPrice - 1)}
                      value={subscriptionForm.initial_payment_amount}
                      onChange={(e) =>
                        updateSubscriptionField(
                          "initial_payment_amount",
                          e.target.value
                        )
                      }
                      placeholder="مبلغ پرداخت‌شده را وارد کنید"
                      required
                    />
                  </>
                )}

                {subscriptionForm.payment_mode !== "none" &&
                  finalPrice > 0 && (
                    <>
                      <label>روش پرداخت</label>

                      <select
                        value={subscriptionForm.initial_payment_method}
                        onChange={(e) =>
                          updateSubscriptionField(
                            "initial_payment_method",
                            e.target.value
                          )
                        }
                      >
                        <option value="cash">نقدی</option>
                        <option value="card">کارت‌خوان</option>
                        <option value="bank_transfer">
                          کارت‌به‌کارت / واریز بانکی
                        </option>
                      </select>

                      <label>تاریخ پرداخت (شمسی)</label>

                      <div className="subscription-date-field">
                        <CalendarDays size={18} />

                        <PersianDateInput
                          value={subscriptionForm.initial_payment_date}
                          onChange={(value) =>
                            updateSubscriptionField(
                              "initial_payment_date",
                              value
                            )
                          }
                        />
                      </div>

                      <label>توضیحات پرداخت (اختیاری)</label>

                      <textarea
                        value={
                          subscriptionForm.initial_payment_description
                        }
                        onChange={(e) =>
                          updateSubscriptionField(
                            "initial_payment_description",
                            e.target.value
                          )
                        }
                        rows={2}
                        maxLength={255}
                        placeholder="مثلاً پرداخت اولیه بابت اشتراک یک‌ماهه"
                      />
                    </>
                  )}
              </div>

              {/* خلاصه مالی */}
              <div className="payment-summary">
                <div>
                  <span>مبلغ کل اشتراک</span>
                  <strong>{formatPrice(finalPrice)}</strong>
                </div>

                <div>
                  <span>پرداخت اولیه</span>
                  <strong>
                    {formatPrice(initialPaymentAmount)}
                  </strong>
                </div>

                <div>
                  <span>باقی‌مانده بدهی</span>
                  <strong>{formatPrice(remainingDebt)}</strong>
                </div>
              </div>

              <div className="plans-modal-actions">
                <button
                  type="button"
                  onClick={() => setSubscriptionModalOpen(false)}
                >
                  انصراف
                </button>

                <button
                  type="submit"
                  disabled={
                    saving ||
                    !members.length ||
                    !activePlans.length
                  }
                >
                  <Save size={17} />
                  {saving ? "در حال ثبت..." : "ثبت اشتراک"}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* جزئیات اشتراک و تاریخچه پرداخت */}
      {detailTarget && (
        <div
          className="plans-modal-overlay"
          onClick={() => {
            setDetailTarget(null);
            setPaymentModalOpen(false);
          }}
        >
          <div
            className="plans-modal subscription-modal"
            style={{ maxWidth: "850px", width: "95%" }}
            onClick={(event) => event.stopPropagation()}
          >
            <div className="plans-modal-header">
              <h3>جزئیات اشتراک و وضعیت مالی</h3>
              <button
                type="button"
                onClick={() => {
                  setDetailTarget(null);
                  setPaymentModalOpen(false);
                }}
                aria-label="بستن"
              >
                <X size={20} />
              </button>
            </div>

            {detailLoading ? (
              <p className="plans-message">در حال دریافت اطلاعات مالی...</p>
            ) : (
              <>
                <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fit, minmax(150px, 1fr))", gap: "12px", margin: "12px 0 20px" }}>
                  <div className="payment-summary">
                    <span>عضو</span>
                    <strong>{detailTarget.member_name || `عضو ${formatNumber(detailTarget.member_id)}`}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>طرح</span>
                    <strong>{detailTarget.plan_name || "—"}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>تاریخ شروع</span>
                    <strong>{formatPersianDate(detailTarget.start_date)}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>تاریخ پایان</span>
                    <strong>{formatPersianDate(detailTarget.end_date)}</strong>
                  </div>
                </div>

                <div style={{ display: "grid", gridTemplateColumns: "repeat(auto-fit, minmax(150px, 1fr))", gap: "12px", marginBottom: "20px" }}>
                  <div className="payment-summary">
                    <span>مبلغ کل</span>
                    <strong>{formatPrice(detailBalance?.total_price ?? detailTarget.total_price ?? detailTarget.price)}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>مجموع پرداختی</span>
                    <strong style={{ color: "#16834a" }}>{formatPrice(detailBalance?.total_paid ?? detailTarget.total_paid)}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>مانده بدهی</span>
                    <strong style={{ color: "#c0392b" }}>{formatPrice(detailBalance?.remaining_debt ?? detailTarget.remaining_debt)}</strong>
                  </div>
                  <div className="payment-summary">
                    <span>وضعیت تسویه</span>
                    <strong>{paymentStatusLabel(detailBalance?.payment_status ?? detailTarget.payment_status)}</strong>
                  </div>
                </div>

                <div style={{ display: "flex", justifyContent: "space-between", alignItems: "center", gap: "12px", flexWrap: "wrap", marginBottom: "12px" }}>
                  <h4 style={{ margin: 0 }}>تاریخچه پرداخت‌ها</h4>
                  <button
                    type="button"
                    className="plans-add"
                    onClick={openPaymentModal}
                    disabled={Number(detailBalance?.remaining_debt ?? detailTarget.remaining_debt ?? 0) <= 0 || detailTarget.status === "cancelled"}
                    title={detailTarget.status === "cancelled" ? "برای اشتراک لغوشده امکان ثبت قسط وجود ندارد" : "ثبت قسط جدید"}
                  >
                    <Plus size={17} />
                    ثبت قسط جدید
                  </button>
                </div>

                {paymentHistory.length === 0 ? (
                  <p className="plans-message">هنوز پرداختی برای این اشتراک ثبت نشده است.</p>
                ) : (
                  <div className="plans-table-scroll">
                    <table className="plans-table">
                      <thead>
                        <tr>
                          <th>شناسه پرداخت</th>
                          <th>مبلغ (تومان)</th>
                          <th>تاریخ</th>
                          <th>روش پرداخت</th>
                          <th>توضیحات</th>
                        </tr>
                      </thead>
                      <tbody>
                        {paymentHistory.map((payment, index) => (
                          <tr key={payment.payment_id || payment.Payment_ID || index}>
                            <td>{formatNumber(payment.payment_id ?? payment.Payment_ID)}</td>
                            <td>{formatNumber(payment.amount ?? payment.Amount)}</td>
                            <td>{formatPersianDate(payment.payment_date ?? payment.PaymentDate)}</td>
                            <td>{paymentMethodLabel(payment.payment_method ?? payment.PaymentMethod)}</td>
                            <td>{payment.description ?? payment.Description ?? "—"}</td>
                          </tr>
                        ))}
                      </tbody>
                    </table>
                  </div>
                )}
              </>
            )}
          </div>
        </div>
      )}

      {/* ثبت قسط جدید */}
      {paymentModalOpen && detailTarget && (
        <div
          className="plans-modal-overlay"
          style={{ zIndex: 1200 }}
          onClick={() => setPaymentModalOpen(false)}
        >
          <div
            className="plans-modal"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="plans-modal-header">
              <h3>ثبت قسط جدید</h3>
              <button type="button" onClick={() => setPaymentModalOpen(false)} aria-label="بستن">
                <X size={20} />
              </button>
            </div>

            <form onSubmit={saveInstallment}>
              <p className="plans-message">
                مانده بدهی: {formatPrice(detailBalance?.remaining_debt ?? detailTarget.remaining_debt)}
              </p>

              <label>مبلغ پرداختی (تومان)</label>
              <input
                type="number"
                min="1"
                max={Number(detailBalance?.remaining_debt ?? detailTarget.remaining_debt ?? 0)}
                value={paymentForm.amount}
                onChange={(e) => setPaymentForm((previous) => ({ ...previous, amount: e.target.value }))}
                required
              />

              <label>روش پرداخت</label>
              <select
                value={paymentForm.payment_method}
                onChange={(e) => setPaymentForm((previous) => ({ ...previous, payment_method: e.target.value }))}
              >
                <option value="cash">نقدی</option>
                <option value="card">کارت‌خوان</option>
                <option value="bank_transfer">کارت‌به‌کارت / واریز بانکی</option>
              </select>

              <label>تاریخ پرداخت (شمسی)</label>
              <div className="subscription-date-field">
                <CalendarDays size={18} />
                <PersianDateInput
                  value={paymentForm.payment_date}
                  onChange={(value) => setPaymentForm((previous) => ({ ...previous, payment_date: value }))}
                />
              </div>

              <label>توضیحات (اختیاری)</label>
              <textarea
                rows={2}
                maxLength={255}
                value={paymentForm.description}
                onChange={(e) => setPaymentForm((previous) => ({ ...previous, description: e.target.value }))}
                placeholder="توضیحات پرداخت..."
              />

              <div className="plans-modal-actions">
                <button type="button" onClick={() => setPaymentModalOpen(false)}>انصراف</button>
                <button type="submit" disabled={saving}>
                  <Save size={17} />
                  {saving ? "در حال ثبت..." : "ثبت پرداخت"}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}

      {/* فرم لغو اشتراک */}
      {cancelTarget && (
        <div
          className="plans-modal-overlay"
          onClick={() => setCancelTarget(null)}
        >
          <div
            className="plans-modal"
            onClick={(event) => event.stopPropagation()}
          >
            <div className="plans-modal-header">
              <h3>لغو اشتراک</h3>

              <button
                type="button"
                onClick={() => setCancelTarget(null)}
                aria-label="بستن"
              >
                <X size={20} />
              </button>
            </div>

            <p>
              لغو اشتراک{" "}
              {cancelTarget.member_name ||
                `عضو ${cancelTarget.member_id}`}{" "}
              - {cancelTarget.plan_name}
            </p>

            <form onSubmit={cancelSubscription}>
              <label>دلیل لغو اشتراک</label>

              <textarea
                value={cancelReason}
                onChange={(e) => setCancelReason(e.target.value)}
                rows={3}
                placeholder="دلیل لغو را وارد کنید..."
                required
              />

              <div className="plans-modal-actions">
                <button
                  type="button"
                  onClick={() => setCancelTarget(null)}
                >
                  انصراف
                </button>

                <button type="submit" disabled={saving}>
                  <Ban size={17} />
                  {saving ? "در حال لغو..." : "تأیید لغو اشتراک"}
                </button>
              </div>
            </form>
          </div>
        </div>
      )}
    </div>
  );
}
