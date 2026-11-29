<?php

require_once __DIR__ . '/../settings.php';
require_once __DIR__ . '/../config.php';
require_once __DIR__ . '/../includes/auth.php';

require_admin(app_url('dashboard.php'));

$exportDir = __DIR__ . '/../storage/exports';
if (!is_dir($exportDir)) {
    mkdir($exportDir, 0775, true);
}

$fileName = 'backup-' . date('Ymd-His') . '.sql';
$filePath = $exportDir . '/' . $fileName;
$handle = fopen($filePath, 'wb');

$tables = mysqli_query($conn, 'SHOW TABLES');

while ($table = mysqli_fetch_array($tables)) {
    $tableName = $table[0];
    $result = mysqli_query($conn, "SELECT * FROM `$tableName`");

    while ($row = mysqli_fetch_assoc($result)) {
        $values = array_map(function ($value) use ($conn) {
            return mysqli_real_escape_string($conn, (string)$value);
        }, array_values($row));

        fwrite($handle, "INSERT INTO `$tableName` VALUES ('" . implode("','", $values) . "');\n");
    }
}

fclose($handle);

header('Content-Type: application/sql');
header('Content-Disposition: attachment; filename=' . $fileName);
readfile($filePath);
exit();

