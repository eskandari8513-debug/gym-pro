
<?php

// جلوگیری از ورود خروجی اضافی به فایل اکسل
ob_start();

ini_set('display_errors', '0');
error_reporting(E_ALL);

require_once '../auth.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Cell\DataType;

use Morilog\Jalali\Jalalian;
use Carbon\Carbon;

try {

    // ======================================
    // تبدیل تاریخ شمسی به میلادی
    // ======================================

    function jalaliToGregorian($date)
    {
        if (empty($date)) {
            return '';
        }

        try {
            return Jalalian::fromFormat('Y/m/d', $date)
                ->toCarbon()
                ->format('Y-m-d');
        } catch (Throwable $e) {
            return '';
        }
    }

    // ======================================
    // تبدیل تاریخ میلادی به شمسی
    // ======================================

    function gregorianToJalali($date)
    {
        if (empty($date)) {
            return '-';
        }

        try {
            return Jalalian::fromCarbon(
                Carbon::parse($date)
            )->format('Y/m/d');
        } catch (Throwable $e) {
            return $date;
        }
    }

    // ======================================
    // دریافت فیلترها
    // ======================================

    $search = trim($_GET['search'] ?? '');
    $fromInput = trim($_GET['from'] ?? '');
    $toInput = trim($_GET['to'] ?? '');

    $from = jalaliToGregorian($fromInput);
    $to = jalaliToGregorian($toInput);

    if ($fromInput !== '' && $from === '') {
        throw new Exception('تاریخ شروع معتبر نیست.');
    }

    if ($toInput !== '' && $to === '') {
        throw new Exception('تاریخ پایان معتبر نیست.');
    }

    if ($from !== '' && $to !== '' && $from > $to) {
        throw new Exception('تاریخ شروع نباید بعد از تاریخ پایان باشد.');
    }

    // ======================================
    // شرط‌های جستجو
    // ======================================

    $where = "
        WHERE
        (? = '' OR members.FirstName LIKE ? OR members.PhoneNumber LIKE ?)
        AND (? = '' OR attendance.AttendanceDate >= ?)
        AND (? = '' OR attendance.AttendanceDate <= ?)
    ";

    $searchLike = '%' . $search . '%';

    // ======================================
    // ایجاد فایل اکسل
    // ======================================

    $spreadsheet = new Spreadsheet();
    $sheet = $spreadsheet->getActiveSheet();

    $sheet->setTitle('گزارش حضور و غیاب');
    $sheet->setRightToLeft(true);

    // ======================================
    // عنوان گزارش
    // ======================================

    $sheet->mergeCells('A1:G1');

    $sheet->setCellValue(
        'A1',
        'گزارش حضور و غیاب باشگاه Gym Pro'
    );

    $sheet->getStyle('A1:G1')->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF'],
            'size' => 16
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '1E88E5']
        ]
    ]);

    $sheet->getRowDimension(1)->setRowHeight(35);

    // ======================================
    // تاریخ تهیه گزارش
    // ======================================

    $sheet->mergeCells('A2:G2');

    $sheet->setCellValue(
        'A2',
        'تاریخ تهیه گزارش: ' . Jalalian::now()->format('Y/m/d')
    );

    $sheet->getStyle('A2:G2')->applyFromArray([
        'font' => [
            'bold' => true,
            'size' => 11
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ]
    ]);

    // ======================================
    // نمایش فیلترها
    // ======================================

    $filterText = 'فیلترها: ';

    $filterText .= $search !== ''
        ? 'نام یا موبایل: ' . $search . ' | '
        : 'نام یا موبایل: همه اعضا | ';

    $filterText .= $fromInput !== ''
        ? 'از تاریخ: ' . $fromInput . ' | '
        : 'از تاریخ: بدون محدودیت | ';

    $filterText .= $toInput !== ''
        ? 'تا تاریخ: ' . $toInput
        : 'تا تاریخ: بدون محدودیت';

    $sheet->mergeCells('A3:G3');
    $sheet->setCellValue('A3', $filterText);

    $sheet->getStyle('A3:G3')->applyFromArray([
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'EAF2F8']
        ]
    ]);

    // ======================================
    // دریافت آمار
    // ======================================

    $sqlStats = "
        SELECT
            COUNT(*) AS total,

            COALESCE(SUM(
                CASE
                    WHEN attendance.ActionType = 'ورود'
                    THEN 1 ELSE 0
                END
            ), 0) AS enter_count,

            COALESCE(SUM(
                CASE
                    WHEN attendance.ActionType = 'خروج'
                    THEN 1 ELSE 0
                END
            ), 0) AS exit_count,

            COUNT(DISTINCT attendance.Member_ID) AS member_count

        FROM attendance

        INNER JOIN members
        ON attendance.Member_ID = members.Member_ID

        $where
    ";

    $stmt = $conn->prepare($sqlStats);

    if (!$stmt) {
        throw new Exception('خطا در آماده‌سازی آمار: ' . $conn->error);
    }

    $stmt->bind_param(
        'sssssss',
        $search,
        $searchLike,
        $searchLike,
        $from,
        $from,
        $to,
        $to
    );

    if (!$stmt->execute()) {
        throw new Exception('خطا در دریافت آمار: ' . $stmt->error);
    }

    $stats = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    // ======================================
    // نمایش آمار
    // ======================================

    $sheet->setCellValue('A5', 'کل رکوردها');
    $sheet->setCellValue('B5', 'تعداد ورودها');
    $sheet->setCellValue('C5', 'تعداد خروج‌ها');
    $sheet->setCellValue('D5', 'اعضای دارای سابقه حضور');

    $sheet->setCellValue('A6', (int)$stats['total']);
    $sheet->setCellValue('B6', (int)$stats['enter_count']);
    $sheet->setCellValue('C6', (int)$stats['exit_count']);
    $sheet->setCellValue('D6', (int)$stats['member_count']);

    $sheet->getStyle('A5:D5')->applyFromArray([
        'font' => [
            'bold' => true,
            'color' => ['rgb' => 'FFFFFF']
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => '34495E']
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER,
            'vertical' => Alignment::VERTICAL_CENTER
        ]
    ]);

    $sheet->getStyle('A6:D6')->applyFromArray([
        'font' => [
            'bold' => true,
            'size' => 12
        ],
        'alignment' => [
            'horizontal' => Alignment::HORIZONTAL_CENTER
        ],
        'fill' => [
            'fillType' => Fill::FILL_SOLID,
            'startColor' => ['rgb' => 'F2F4F4']
        ]
    ]);

    // ======================================
    // عنوان ستون‌ها
    // ======================================

    $headers = [
        'A8' => 'کد حضور',
        'B8' => 'نام عضو',
        'C8' => 'شماره موبایل',
        'D8' => 'تاریخ',
        'E8' => 'ساعت',
        'F8' => 'عملیات',
        'G8' => 'دستگاه'
    ];

    foreach ($headers as $cell => $value) {
        $sheet->setCellValue($cell, $value);
    }

    $sheet->getStyle('A8:G8')->applyFromArray([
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

    $sheet->getRowDimension(8)->setRowHeight(25);

    // ======================================
    // دریافت رکوردهای حضور و غیاب
    // ======================================

    $sql = "
        SELECT
            attendance.*,
            members.FirstName,
            members.PhoneNumber

        FROM attendance

        INNER JOIN members
        ON attendance.Member_ID = members.Member_ID

        $where

        ORDER BY
            attendance.AttendanceDate DESC,
            attendance.AttendanceTime DESC
    ";

    $stmt = $conn->prepare($sql);

    if (!$stmt) {
        throw new Exception('خطا در آماده‌سازی اطلاعات: ' . $conn->error);
    }

    $stmt->bind_param(
        'sssssss',
        $search,
        $searchLike,
        $searchLike,
        $from,
        $from,
        $to,
        $to
    );

    if (!$stmt->execute()) {
        throw new Exception('خطا در دریافت اطلاعات: ' . $stmt->error);
    }

    $result = $stmt->get_result();

    $rowNumber = 9;

    while ($row = $result->fetch_assoc()) {

        $sheet->setCellValue(
            "A$rowNumber",
            (int)$row['Attendance_ID']
        );

        $sheet->setCellValueExplicit(
            "B$rowNumber",
            $row['FirstName'] ?? '',
            DataType::TYPE_STRING
        );

        $sheet->setCellValueExplicit(
            "C$rowNumber",
            $row['PhoneNumber'] ?? '',
            DataType::TYPE_STRING
        );

        $sheet->setCellValue(
            "D$rowNumber",
            gregorianToJalali($row['AttendanceDate'])
        );

        $sheet->setCellValueExplicit(
            "E$rowNumber",
            $row['AttendanceTime'] ?? '',
            DataType::TYPE_STRING
        );

        $sheet->setCellValueExplicit(
            "F$rowNumber",
            $row['ActionType'] ?? '',
            DataType::TYPE_STRING
        );

        $sheet->setCellValueExplicit(
            "G$rowNumber",
            $row['DeviceType'] ?? '',
            DataType::TYPE_STRING
        );

        if (($row['ActionType'] ?? '') === 'ورود') {
            $sheet->getStyle("F$rowNumber")
                ->getFont()
                ->getColor()
                ->setRGB('008000');

        } elseif (($row['ActionType'] ?? '') === 'خروج') {
            $sheet->getStyle("F$rowNumber")
                ->getFont()
                ->getColor()
                ->setRGB('FF0000');
        }

        $rowNumber++;
    }

    $stmt->close();

    // ======================================
    // تنظیم ظاهر جدول
    // ======================================

    $lastRow = max(8, $rowNumber - 1);

    $sheet->getStyle("A8:G$lastRow")
        ->getBorders()
        ->getAllBorders()
        ->setBorderStyle(Border::BORDER_THIN);

    $sheet->getStyle("A8:G$lastRow")
        ->getAlignment()
        ->setHorizontal(Alignment::HORIZONTAL_CENTER);

    $sheet->getStyle("A8:G$lastRow")
        ->getAlignment()
        ->setVertical(Alignment::VERTICAL_CENTER);

    // رنگ‌بندی ردیف‌ها

    for ($i = 9; $i <= $lastRow; $i++) {

        if ($i % 2 === 0) {

            $sheet->getStyle("A$i:G$i")
                ->getFill()
                ->setFillType(Fill::FILL_SOLID);

            $sheet->getStyle("A$i:G$i")
                ->getFill()
                ->getStartColor()
                ->setRGB('F4F6F7');
        }
    }

    // ======================================
    // عرض ستون‌ها
    // ======================================

    $widths = [
        'A' => 14,
        'B' => 24,
        'C' => 20,
        'D' => 18,
        'E' => 16,
        'F' => 16,
        'G' => 20
    ];

    foreach ($widths as $column => $width) {
        $sheet->getColumnDimension($column)->setWidth($width);
    }

    // ======================================
    // تنظیمات نهایی
    // ======================================

    $sheet->freezePane('A9');
    $sheet->setAutoFilter("A8:G$lastRow");

    // ======================================
    // ساخت فایل موقت اکسل
    // ======================================

    $tempFile = tempnam(sys_get_temp_dir(), 'gym_attendance_');

    if ($tempFile === false) {
        throw new Exception('امکان ساخت فایل موقت وجود ندارد.');
    }

    $writer = new Xlsx($spreadsheet);

    // ذخیره واقعی فایل پیش از ارسال
    $writer->save($tempFile);

    if (!file_exists($tempFile) || filesize($tempFile) === 0) {
        throw new Exception('فایل اکسل به‌درستی ساخته نشده است.');
    }

    // آزادسازی حافظه
    $spreadsheet->disconnectWorksheets();
    unset($spreadsheet, $writer);

    // پاک کردن هر خروجی احتمالی قبل از هدر دانلود
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    // ======================================
    // ارسال فایل برای دانلود
    // ======================================

    $filename = 'Attendance_Report_' . date('Y-m-d') . '.xlsx';

    header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');

    header(
        'Content-Disposition: attachment; filename="' . $filename . '"'
    );

    header('Content-Length: ' . filesize($tempFile));
    header('Cache-Control: max-age=0');
    header('Pragma: public');

    readfile($tempFile);

    unlink($tempFile);

    exit();

} catch (Throwable $e) {

    // حذف خروجی‌های احتمالی
    while (ob_get_level() > 0) {
        ob_end_clean();
    }

    http_response_code(500);

    echo '<div style="direction:rtl;font-family:tahoma;padding:25px;">';
    echo '<h3>خطا در ساخت فایل اکسل</h3>';
    echo '<p>' . htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8') . '</p>';
    echo '</div>';

    exit();
}
