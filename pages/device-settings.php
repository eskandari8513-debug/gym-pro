<?php

require_once '../auth.php';
require_once '../db.php';

if(isset($_POST['save']))
{
    $deviceName=$_POST['device-name'];
    $deviceType=$_POST['device-type'];
    $ip=$_POST['ip'];
    $port=$_POST['port'];
    $status=$_POST['status'];

    $check=mysqli_query($conn,"SELECT * FROM device_settings");

    if(mysqli_num_rows($check)>0)
    {
        $sql="UPDATE device_settings SET

        DeviceName='$deviceName',
        DeviceType='$deviceType',
        IPAddress='$ip',
        Port='$port',
        Status='$status'";
    }
    else
    {
        $sql="INSERT INTO device_settings

        (DeviceName,DeviceType,IPAddress,Port,Status)

        VALUES

        ('$deviceName',
         '$deviceType',
         '$ip',
         '$port',
         '$status')";
    }

    if(mysqli_query($conn,$sql))
    {
        echo "<script>alert('تنظیمات ذخیره شد');</script>";
    }
}

$result=mysqli_query($conn,"SELECT * FROM device_settings");
$row=mysqli_fetch_assoc($result);

include '../includes/header.php';
include '../includes/sidebar.php';
include '../includes/navbar.php';

?>

<div class="content">

<h2>تنظیمات دستگاه حضور و غیاب</h2>

<form method="POST">

<div class="form-group">

<label>نام دستگاه</label>

<input
type="text"
name="device-name"
value="<?php echo $row['DeviceName'] ?? ''; ?>"
required>

</div>

<div class="form-group">

<label>نوع دستگاه</label>

<select name="device-type">

<option value="ZKTeco"
<?php if(($row['DeviceType'] ?? '')=="ZKTeco") echo "selected"; ?>>
ZKTeco
</option>

<option value="Suprema"
<?php if(($row['DeviceType'] ?? '')=="Suprema") echo "selected"; ?>>
Suprema
</option>

<option value="Anviz"
<?php if(($row['DeviceType'] ?? '')=="Anviz") echo "selected"; ?>>
Anviz
</option>

</select>

</div>

<div class="form-group">

<label>IP Address</label>

<input
type="text"
name="ip"
value="<?php echo $row['IPAddress'] ?? ''; ?>">

</div>

<div class="form-group">

<label>Port</label>

<input
type="text"
name="port"
value="<?php echo $row['Port'] ?? '4370'; ?>">

</div>

<div class="form-group">

<label>وضعیت</label>

<select name="status">

<option value="Active"
<?php if(($row['Status'] ?? '')=="Active") echo "selected"; ?>>
فعال
</option>

<option value="Inactive"
<?php if(($row['Status'] ?? '')=="Inactive") echo "selected"; ?>>
غیرفعال
</option>

</select>

</div>

<button
type="submit"
name="save">

ذخیره تنظیمات

</button>

</form>

</div>

<?php include '../includes/footer.php'; ?>