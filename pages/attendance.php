<?php

require_once '../auth.php';
require_once '../db.php';
require_once '../vendor/autoload.php';

use Morilog\Jalali\Jalalian;
use Carbon\Carbon;

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

// اطلاعات دستگاه
$device = mysqli_query($conn,"SELECT * FROM device_settings LIMIT 1");
$deviceRow = mysqli_fetch_assoc($device);

// وضعیت اتصال
$statusColor = "red";
$statusText = "غیرفعال";

if(!empty($deviceRow['LastPing']))
{
    $last = strtotime($deviceRow['LastPing']);

    if((time() - $last) < 60)
    {
        $statusColor = "green";
        $statusText = "متصل";
    }
}

// تاریخ امروز (میلادی)
$today = date("Y-m-d");

// آمار امروز
$q1 = mysqli_query($conn,"SELECT COUNT(*) AS total FROM attendance WHERE AttendanceDate='$today' AND ActionType='ورود'");
$todayEnter = mysqli_fetch_assoc($q1);

$q2 = mysqli_query($conn,"SELECT COUNT(*) AS total FROM attendance WHERE AttendanceDate='$today' AND ActionType='خروج'");
$todayExit = mysqli_fetch_assoc($q2);

$q3 = mysqli_query($conn,"SELECT COUNT(*) AS total FROM members");
$totalMembers = mysqli_fetch_assoc($q3);

// آخرین حضور و غیاب
$sql = "SELECT attendance.*, members.FirstName
FROM attendance
INNER JOIN members
ON attendance.Member_ID = members.Member_ID
ORDER BY Attendance_ID DESC";

$result = mysqli_query($conn,$sql);

?>

<div class="content">

<h2>سیستم حضور و غیاب</h2>

<div class="cards">

<div class="card">
<h3>کل اعضا</h3>
<p><?= $totalMembers['total']; ?></p>
</div>

<div class="card">
<h3>ورودهای امروز</h3>
<p><?= $todayEnter['total']; ?></p>
</div>

<div class="card">
<h3>خروج‌های امروز</h3>
<p><?= $todayExit['total']; ?></p>
</div>

</div>

<br>

<div class="card">

<h3>وضعیت دستگاه</h3>

<table border="1" width="100%">

<tr>
<td>نام دستگاه</td>
<td><?= $deviceRow['DeviceName'] ?? '-'; ?></td>
</tr>

<tr>
<td>نوع دستگاه</td>
<td><?= $deviceRow['DeviceType'] ?? '-'; ?></td>
</tr>

<tr>
<td>IP Address</td>
<td><?= $deviceRow['IPAddress'] ?? '-'; ?></td>
</tr>

<tr>
<td>Port</td>
<td><?= $deviceRow['Port'] ?? '-'; ?></td>
</tr>

<tr>
<td>وضعیت دستگاه</td>
<td>

<?php

if(($deviceRow['Status'] ?? '')=="Active")
{
    echo "<span style='color:green;font-weight:bold;'>🟢 فعال</span>";
}
else
{
    echo "<span style='color:red;font-weight:bold;'>🔴 غیرفعال</span>";
}

?>

</td>
</tr>

<tr>
<td>آخرین ارتباط</td>
<td><?= $deviceRow['LastPing'] ?? '-'; ?></td>
</tr>

<tr>
<td>وضعیت اتصال</td>
<td>

<span style="color:<?= $statusColor ?>;font-weight:bold;">
<?= $statusText ?>
</span>

</td>
</tr>

</table>

</div>

<br>

<div class="card">

<h3>وضعیت سیستم</h3>

<div style="padding:20px;font-size:18px;">

🟢 سیستم آماده دریافت اطلاعات از دستگاه اثر انگشت

</div>

</div>

<br>

<div class="card">

<h3>آخرین ورود و خروج‌ها</h3>

<table border="1" width="100%">

<tr>

<th>کد</th>
<th>نام عضو</th>
<th>تاریخ</th>
<th>ساعت</th>
<th>عملیات</th>
<th>دستگاه</th>

</tr>

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?= $row['Attendance_ID']; ?></td>

<td><?= $row['FirstName']; ?></td>

<td>

<?php

echo Jalalian::fromCarbon(
    Carbon::parse($row['AttendanceDate'])
)->format('Y/m/d');

?>

</td>

<td><?= $row['AttendanceTime']; ?></td>

<td><?= $row['ActionType']; ?></td>

<td><?= $row['DeviceType']; ?></td>

</tr>

<?php } ?>

</table>

</div>

</div>

<?php include '../includes/footer.php'; ?>