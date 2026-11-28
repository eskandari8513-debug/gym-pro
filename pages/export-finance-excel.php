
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
use PhpOffice\PhpSpreadsheet\Cell\DataType;

adminEmployee();
$conn->set_charset("utf8mb4");

// -------------------------
// توابع کمکی
// -------------------------

function exportFinanceDate($date) {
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

function exportFinanceJalaliToGregorian($date) {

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

function exportFinanceMethod($method) {
    return [
        'cash' => 'نقدی',
        'card' => 'کارت‌خوان',
        'online' => 'آنلاین'
    ][$method] ?? $method;
}

function exportFinanceType($type) {
    return [
        'subscription' => 'عضویت',
        'service' => 'خدمات جانبی'
    ][$type] ?? $type;
}

// ثبت متن به صورت رشته معمولی در اکسل
function exportFinanceText($sheet, $cell, $value) {
    $sheet->setCellValueExplicit(
        $cell,
        (string)$value,
        DataType::TYPE_STRING
    );
}

// -------------------------
// دریافت فیلتر تاریخ
// -------------------------

$from = trim($_GET['from'] ?? '');
$to = trim($_GET['to'] ?? '');

$fromGregorian = '';
$toGregorian = '';

if ($from !== '') {
    $converted = exportFinanceJalaliToGregorian($from);

    if ($converted !== false) {
        $fromGregorian = $converted;
    } else {
        $from = '';
    }
}

if ($to !== '') {
    $converted = exportFinanceJalaliToGregorian($to);

    if ($converted !== false) {
        $toGregorian = $converted;
    } else {
        $to = '';
    }
}

// بررسی ترتیب تاریخ‌ها
if (
    $fromGregorian !== '' &&
    $toGregorian !== '' &&
    $fromGregorian > $toGregorian
) {
    $from = '';
    $to = '';
    $fromGregorian = '';
    $toGregorian = '';
}

// -------------------------
// ساخت شرط فیلتر
// -------------------------

$where = [];
$params = [];
$bindTypes = '';

if ($fromGregorian !== '') {
    $where[] = "PaymentDate >= ?";
    $params[] = $fromGregorian;
    $bindTypes .= 's';
}

if ($toGregorian !== '') {
    $where[] = "PaymentDate < DATE_ADD(?, INTERVAL 1 DAY)";
    $params[] = $toGregorian;
    $bindTypes .= 's';
}

$whereSQL = $where
    ? "WHERE " . implode(" AND ", $where)
    : "";

// -------------------------
// اجرای کوئری
// -------------------------

function exportFinanceQuery($conn, $sql, $params = [], $types = '') {

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        die("خطا در دریافت اطلاعات: " . $conn->error);
    }

    if ($params) {
        $stmt->bind_param($types, ...$params);
    }

    $stmt->execute();

    return $stmt;
}

// -------------------------
// خلاصه درآمد در بازه انتخابی
// -------------------------

$summarySQL = "
    SELECT
        COUNT(*) AS TotalPayments,

        COALESCE(SUM(Amount), 0) AS TotalIncome,

        COALESCE(SUM(
            CASE
                WHEN PaymentType = 'subscription'
                THEN Amount ELSE 0
            END
        ), 0) AS SubscriptionIncome,

        COALESCE(SUM(
            CASE
                WHEN PaymentType = 'service'
                THEN Amount ELSE 0
            END
        ), 0) AS ServiceIncome

    FROM payments

    $whereSQL
";

$summaryStmt = exportFinanceQuery(
    $conn,
    $summarySQL,
    $params,
    $bindTypes
);

$summary = $summaryStmt->get_result()->fetch_assoc();

// -------------------------
// درآمد امروز، هفته و ماه
// مطابق گزارش مالی اصلی
// -------------------------

$periodSQL = "
    SELECT

        COALESCE(SUM(
            CASE
                WHEN DATE(PaymentDate) = CURDATE()
                THEN Amount ELSE 0
            END
        ), 0) AS TodayIncome,

        COALESCE(SUM(
            CASE
                WHEN YEARWEEK(PaymentDate, 1) = YEARWEEK(CURDATE(), 1)
                THEN Amount ELSE 0
            END
        ), 0) AS WeekIncome,

        COALESCE(SUM(
            CASE
                WHEN YEAR(PaymentDate) = YEAR(CURDATE())
                AND MONTH(PaymentDate) = MONTH(CURDATE())
                THEN Amount ELSE 0
            END
        ), 0) AS MonthIncome

    FROM payments
";

$periodStmt = $conn->prepare($periodSQL);

if (!$periodStmt) {
    die("خطا در دریافت درآمد دوره‌ای: " . $conn->error);
}

$periodStmt->execute();

$period = $periodStmt->get_result()->fetch_assoc();

// -------------------------
// دریافت تمام تراکنش‌های بازه
// بدون محدودیت ۵۰ مورد
// -------------------------

$transactionsSQL = "
    SELECT
        payments.Payment_ID,
        payments.Amount,
        payments.PaymentDate,
        payments.PaymentMethod,
        payments.PaymentType,
        payments.Description,
        members.FirstName

    FROM payments

    INNER JOIN members
        ON payments.Member_ID = members.Member_ID

    $whereSQL

    ORDER BY
        payments.PaymentDate DESC,
        payments.Payment_ID DESC
";

$transactionsStmt = exportFinanceQuery(
    $conn,
    $transactionsSQL,
    $params,
    $bindTypes
);

$transactions = $transactionsStmt->get_result();

// -------------------------
// ساخت فایل اکسل
// -------------------------

$spreadsheet = new Spreadsheet();
$sheet = $spreadsheet->getActiveSheet();

$sheet->setTitle('گزارش مالی');
$sheet->setRightToLeft(true);

// عنوان
$sheet->mergeCells('A1:G1');

$sheet->setCellValue(
    'A1',
    'گزارش مالی باشگاه Gym Pro'
);

// تاریخ تهیه گزارش
$sheet->mergeCells('A2:G2');

$sheet->setCellValue(
    'A2',
    'تاریخ تهیه گزارش: ' . Jalalian::now()->format('Y/m/d')
);

// بازه گزارش
$rangeText = 'بازه گزارش: ';

$rangeText .= $from !== '' ? $from : 'ابتدای اطلاعات';

$rangeText .= ' تا ';

$rangeText .= $to !== '' ? $to : 'امروز';

$sheet->mergeCells('A3:G3');
$sheet->setCellValue('A3', $rangeText);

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

// -------------------------
// بخش خلاصه درآمد
// -------------------------

$sheet->mergeCells('A5:B5');

$sheet->setCellValue('A5', 'خلاصه درآمد در بازه انتخابی');

$sheet->setCellValue('A6', 'عنوان');
$sheet->setCellValue('B6', 'مبلغ / تعداد');

$sheet->setCellValue('A7', 'کل درآمد');
$sheet->setCellValue('B7', (float)$summary['TotalIncome']);

$sheet->setCellValue('A8', 'درآمد عضویت‌ها');
$sheet->setCellValue('B8', (float)$summary['SubscriptionIncome']);

$sheet->setCellValue('A9', 'درآمد خدمات جانبی');
$sheet->setCellValue('B9', (float)$summary['ServiceIncome']);

$sheet->setCellValue('A10', 'تعداد تراکنش‌ها');
$sheet->setCellValue('B10', (int)$summary['TotalPayments']);

// -------------------------
// بخش درآمد دوره‌ای
// -------------------------

$sheet->mergeCells('D5:E5');

$sheet->setCellValue('D5', 'درآمد دوره‌ای');

$sheet->setCellValue('D6', 'عنوان');
$sheet->setCellValue('E6', 'مبلغ (تومان)');

$sheet->setCellValue('D7', 'درآمد امروز');
$sheet->setCellValue('E7', (float)$period['TodayIncome']);

$sheet->setCellValue('D8', 'درآمد این هفته');
$sheet->setCellValue('E8', (float)$period['WeekIncome']);

$sheet->setCellValue('D9', 'درآمد این ماه');
$sheet->setCellValue('E9', (float)$period['MonthIncome']);

// استایل عنوان بخش‌ها
foreach (['A5:B5', 'D5:E5'] as $range) {

    $sheet->getStyle($range)->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF']
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '1976D2']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ]
    ]);
}

// استایل سرستون‌های خلاصه
foreach (['A6:B6', 'D6:E6'] as $range) {

    $sheet->getStyle($range)->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF']
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '28A745']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ]
    ]);
}

// -------------------------
// جدول تراکنش‌ها
// -------------------------

$headerRow = 12;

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
    $sheet->setCellValue($column . $headerRow, $header);
    $column++;
}

$sheet->getStyle("A$headerRow:G$headerRow")->applyFromArray([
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

$sheet->getRowDimension($headerRow)->setRowHeight(25);

// درج تراکنش‌ها
$row = $headerRow + 1;
$total = 0;
$count = 0;

while ($data = $transactions->fetch_assoc()) {

    exportFinanceText($sheet, "A$row", $data['Payment_ID']);
    exportFinanceText($sheet, "B$row", $data['FirstName']);

    $sheet->setCellValue("C$row", (float)$data['Amount']);

    exportFinanceText(
        $sheet,
        "D$row",
        exportFinanceDate($data['PaymentDate'])
    );

    exportFinanceText(
        $sheet,
        "E$row",
        exportFinanceMethod($data['PaymentMethod'])
    );

    exportFinanceText(
        $sheet,
        "F$row",
        exportFinanceType($data['PaymentType'])
    );

    exportFinanceText(
        $sheet,
        "G$row",
        $data['Description'] ?: '-'
    );

    $total += (float)$data['Amount'];
    $count++;

    $row++;
}

// -------------------------
// جمع کل جدول
// -------------------------

$sheet->mergeCells("A$row:B$row");

$sheet->setCellValue("A$row", 'جمع کل تراکنش‌ها');

$sheet->setCellValue("C$row", $total);

$sheet->setCellValue("D$row", 'تعداد تراکنش‌ها');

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

// -------------------------
// تنظیم ظاهر جدول‌ها
// -------------------------

$lastRow = $row;

$sheet->getStyle("A12:G$lastRow")
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

$sheet->getStyle("A12:G$lastRow")
    ->getAlignment()
    ->setHorizontal(Alignment::HORIZONTAL_CENTER);

$sheet->getStyle("C13:C$lastRow")
    ->getNumberFormat()
    ->setFormatCode('#,##0');

$sheet->getStyle('B7:B9')
    ->getNumberFormat()
    ->setFormatCode('#,##0');

$sheet->getStyle('E7:E9')
    ->getNumberFormat()
    ->setFormatCode('#,##0');

// کادر بخش خلاصه
$sheet->getStyle('A6:B10')
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

$sheet->getStyle('D6:E9')
    ->getBorders()
    ->getAllBorders()
    ->setBorderStyle(Border::BORDER_THIN);

// عرض ستون‌ها
$widths = [
    'A' => 20,
    'B' => 24,
    'C' => 20,
    'D' => 20,
    'E' => 20,
    'F' => 22,
    'G' => 38
];

foreach ($widths as $column => $width) {
    $sheet->getColumnDimension($column)->setWidth($width);
}

// ثابت ماندن سرستون هنگام اسکرول
$sheet->freezePane('A13');

// -------------------------
// دانلود فایل
// -------------------------

$filename = 'GymPro_Finance_' .
    Jalalian::now()->format('Y-m-d') .
    '.xlsx';

if (ob_get_length()) {
    ob_end_clean();
}

header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

header(
    'Content-Disposition: attachment; filename="' . $filename . '"'
);

header('Cache-Control: max-age=0');

$writer = new Xlsx($spreadsheet);

$writer->save('php://output');

$summaryStmt->close();
$periodStmt->close();
$transactionsStmt->close();

$conn->close();

exit();

?>
