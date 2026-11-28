
<?php

require_once '../auth.php';
require_once '../role.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;

adminEmployee();

$conn->set_charset("utf8mb4");

// دریافت فیلترها
$search = trim($_GET['search'] ?? '');
$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');
$method = $_GET['method'] ?? '';
$type = $_GET['type'] ?? '';

$allowedMethods = ['cash', 'card', 'online'];
$allowedTypes = ['subscription', 'service'];

// تبدیل تاریخ شمسی به میلادی
function excelJalaliToGregorian($date) {

    if (!preg_match('/^\d{4}\/\d{1,2}\/\d{1,2}$/', $date)) {
        return false;
    }

    try {
        $parts = explode('/', $date);

        $jalali = Jalalian::fromFormat(
            'Y/m/d',
            sprintf('%04d/%02d/%02d', $parts[0], $parts[1], $parts[2])
        );

        return $jalali->toCarbon()->format('Y-m-d');

    } catch (Throwable $e) {
        return false;
    }
}

// تبدیل تاریخ میلادی به شمسی
function excelJalaliDate($date) {

    if (!$date || $date === '0000-00-00') {
        return '-';
    }

    try {
        return Jalalian::fromDateTime(
            new DateTime($date)
        )->format('Y/m/d');

    } catch (Throwable $e) {
        return '-';
    }
}

// ترجمه روش پرداخت
function excelPaymentMethod($method) {

    return [
        'cash' => 'نقدی',
        'card' => 'کارت‌خوان',
        'online' => 'آنلاین'
    ][$method] ?? $method;
}

// ترجمه نوع تراکنش
function excelPaymentType($type) {

    return [
        'subscription' => 'عضویت',
        'service' => 'خدمات جانبی'
    ][$type] ?? $type;
}

// اعتبارسنجی تاریخ‌ها
$fromGregorian = '';
$toGregorian = '';

if ($from !== '') {

    $converted = excelJalaliToGregorian($from);

    if ($converted !== false) {
        $fromGregorian = $converted;
    } else {
        $from = '';
    }
}

if ($to !== '') {

    $converted = excelJalaliToGregorian($to);

    if ($converted !== false) {
        $toGregorian = $converted;
    } else {
        $to = '';
    }
}

// اگر ترتیب تاریخ‌ها اشتباه باشد، فیلتر تاریخ حذف می‌شود
if (
    $fromGregorian !== '' &&
    $toGregorian !== '' &&
    $fromGregorian > $toGregorian
) {
    $fromGregorian = '';
    $toGregorian = '';
}

// ساخت شروط جستجو
$where = [];
$params = [];
$bindTypes = '';

if ($search !== '') {

    $where[] = "members.FirstName LIKE ?";
    $params[] = "%$search%";
    $bindTypes .= 's';
}

if ($fromGregorian !== '') {

    $where[] = "payments.PaymentDate >= ?";
    $params[] = $fromGregorian;
    $bindTypes .= 's';
}

if ($toGregorian !== '') {

    $where[] = "payments.PaymentDate < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $toGregorian;
    $bindTypes .= 's';
}

if (in_array($method, $allowedMethods, true)) {

    $where[] = "payments.PaymentMethod = ?";
    $params[] = $method;
    $bindTypes .= 's';

} else {
    $method = '';
}

if (in_array($type, $allowedTypes, true)) {

    $where[] = "payments.PaymentType = ?";
    $params[] = $type;
    $bindTypes .= 's';

} else {
    $type = '';
}

$whereSQL = $where
    ? "WHERE " . implode(" AND ", $where)
    : "";

// دریافت اطلاعات پرداخت‌ها
$sql = "
    SELECT
        payments.*,
        members.FirstName
    FROM payments
    INNER JOIN members
        ON payments.Member_ID = members.Member_ID
    $whereSQL
    ORDER BY payments.PaymentDate DESC,
             payments.Payment_ID DESC
";

$stmt = $conn->prepare($sql);

if (!$stmt) {
    die("خطا در دریافت اطلاعات: " . $conn->error);
}

if ($params) {
    $stmt->bind_param($bindTypes, ...$params);
}

$stmt->execute();

$result = $stmt->get_result();

// ساخت فایل اکسل
$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('گزارش پرداخت‌ها');
$sheet->setRightToLeft(true);

// عنوان اصلی
$sheet->mergeCells('A1:G1');

$sheet->setCellValue(
    'A1',
    'گزارش پرداخت‌های باشگاه Gym Pro'
);

// تاریخ تهیه گزارش
$sheet->mergeCells('A2:G2');

$sheet->setCellValue(
    'A2',
    'تاریخ تهیه گزارش: ' . Jalalian::now()->format('Y/m/d')
);

// نمایش فیلترهای اعمال‌شده
$filterDescription = 'فیلترها: ';

$filterDescription .= $search !== ''
    ? 'نام عضو: ' . $search . ' | '
    : 'همه اعضا | ';

$filterDescription .= $from !== ''
    ? 'از تاریخ: ' . $from . ' | '
    : '';

$filterDescription .= $to !== ''
    ? 'تا تاریخ: ' . $to . ' | '
    : '';

$filterDescription .= $method !== ''
    ? 'روش پرداخت: ' . excelPaymentMethod($method) . ' | '
    : '';

$filterDescription .= $type !== ''
    ? 'نوع تراکنش: ' . excelPaymentType($type)
    : '';

$sheet->mergeCells('A3:G3');
$sheet->setCellValue('A3', $filterDescription);

// استایل عنوان
$sheet->getStyle('A1:G1')->applyFromArray([
    'font' => [
        'bold' => true,
        'size' => 16,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '1976D2']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(1)->setRowHeight(32);

$sheet->getStyle('A2:G3')->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

// سرستون‌ها
$headers = [
    'کد پرداخت',
    'نام عضو',
    'مبلغ (تومان)',
    'تاریخ پرداخت',
    'روش پرداخت',
    'نوع تراکنش',
    'توضیحات'
];

$column = 'A';

foreach ($headers as $header) {

    $sheet->setCellValue($column . '5', $header);
    $column++;
}

// استایل سرستون‌ها
$sheet->getStyle('A5:G5')->applyFromArray([
    'font' => [
        'bold' => true,
        'color' => ['rgb' => 'FFFFFF']
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => '28A745']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

$sheet->getRowDimension(5)->setRowHeight(25);

// درج اطلاعات
$row = 6;
$total = 0;
$count = 0;

while ($data = $result->fetch_assoc()) {

    $sheet->setCellValue("A$row", $data['Payment_ID']);
    $sheet->setCellValue("B$row", $data['FirstName']);
    $sheet->setCellValue("C$row", (float)$data['Amount']);
    $sheet->setCellValue(
        "D$row",
        excelJalaliDate($data['PaymentDate'])
    );
    $sheet->setCellValue(
        "E$row",
        excelPaymentMethod($data['PaymentMethod'])
    );
    $sheet->setCellValue(
        "F$row",
        excelPaymentType($data['PaymentType'])
    );
    $sheet->setCellValue(
        "G$row",
        $data['Description'] ?: '-'
    );

    $total += (float)$data['Amount'];
    $count++;

    $row++;
}

// ردیف جمع کل
$sheet->mergeCells("A$row:B$row");

$sheet->setCellValue(
    "A$row",
    "جمع کل درآمد"
);

$sheet->setCellValue("C$row", $total);

$sheet->setCellValue("D$row", "تعداد تراکنش‌ها");
$sheet->setCellValue("E$row", $count);

$sheet->getStyle("A$row:G$row")->applyFromArray([
    'font' => [
        'bold' => true
    ],
    'fill' => [
        'fillType' => Fill::FILL_SOLID,
        'startColor' => ['rgb' => 'FFF59D']
    ],
    'alignment' => [
        'horizontal' => Alignment::HORIZONTAL_CENTER,
        'vertical' => Alignment::VERTICAL_CENTER
    ]
]);

// کادر جدول
$lastRow = $row;

$sheet->getStyle("A5:G$lastRow")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

// وسط‌چین کردن اطلاعات
$sheet->getStyle("A5:G$lastRow")
    ->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

// فرمت مبلغ
$sheet->getStyle("C6:C$lastRow")
    ->getNumberFormat()
    ->setFormatCode('#,##0');

// تنظیم عرض ستون‌ها
$widths = [
    'A' => 15,
    'B' => 22,
    'C' => 20,
    'D' => 18,
    'E' => 18,
    'F' => 20,
    'G' => 35
];

foreach ($widths as $column => $width) {
    $sheet->getColumnDimension($column)->setWidth($width);
}

// ثابت ماندن سرستون هنگام اسکرول
$sheet->freezePane('A6');

// خروجی فایل
$filename = 'GymPro_Payments_' .
    Jalalian::now()->format('Y-m-d') .
    '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);
$writer->save('php://output');

$stmt->close();
$conn->close();

exit();

?>
