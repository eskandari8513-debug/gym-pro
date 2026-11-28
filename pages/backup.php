<?php

require_once '../auth.php';

$dbHost="localhost";
$dbUser="root";
$dbPass="";
$dbName="gymmanagement";

$backupFile=$dbName."_".date("Y-m-d_H-i-s").".sql";

header("Content-Type: application/octet-stream");
header("Content-Disposition: attachment; filename=$backupFile");

passthru("C:\\xampp82\\mysql\\bin\\mysqldump.exe --user=$dbUser --password=$dbPass $dbName");

exit();