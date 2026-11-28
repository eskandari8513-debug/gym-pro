<?php

require_once '../auth.php';
require_once '../db.php';

$sql = "
SELECT
attendance.*,
members.FirstName
FROM attendance
INNER JOIN members
ON attendance.Member_ID = members.Member_ID
ORDER BY Attendance_ID DESC
LIMIT 10
";

$result = mysqli_query($conn,$sql);

?>

<table class="table table-bordered table-hover">

<tr>

<th>عضو</th>
<th>تاریخ</th>
<th>ساعت</th>
<th>عملیات</th>

</tr>

<?php while($row=mysqli_fetch_assoc($result)){ ?>

<tr>

<td><?php echo $row['FirstName']; ?></td>

<td><?php echo $row['AttendanceDate']; ?></td>

<td><?php echo $row['AttendanceTime']; ?></td>

<td>

<?php

if($row['ActionType']=="ورود")
{
    echo "<span style='color:green;font-weight:bold;'>🟢 ورود</span>";
}
else
{
    echo "<span style='color:red;font-weight:bold;'>🔴 خروج</span>";
}

?>

</td>

</tr>

<?php } ?>

</table>