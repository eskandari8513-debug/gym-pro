<?php

require_once 'db.php';

if(!isset($_GET['member_id']))
{
    exit("Member ID Required");
}

$memberID = intval($_GET['member_id']);

$check = mysqli_query($conn,"
SELECT Member_ID
FROM members
WHERE Member_ID='$memberID'
");

if(mysqli_num_rows($check)==0)
{
    exit("Member Not Found");
}

$date=date("Y-m-d");
$time=date("H:i:s");

$last=mysqli_query($conn,"
SELECT ActionType
FROM attendance
WHERE Member_ID='$memberID'
ORDER BY Attendance_ID DESC
LIMIT 1
");

if(mysqli_num_rows($last)>0)
{
    $row=mysqli_fetch_assoc($last);

    if($row['ActionType']=="ورود")
        $action="خروج";
    else
        $action="ورود";
}
else
{
    $action="ورود";
}

mysqli_query($conn,"
INSERT INTO attendance
(Member_ID,AttendanceDate,AttendanceTime,ActionType,DeviceType)
VALUES
('$memberID','$date','$time','$action','Fingerprint')
");

mysqli_query($conn,"
UPDATE device_settings
SET LastPing=NOW(),Status='Active'
");

echo "OK";