<?php

require_once __DIR__ . '/config.php';

$conn = mysqli_connect(
    $dbConfig['host'],
    $dbConfig['user'],
    $dbConfig['pass'],
    $dbConfig['name'],
    $dbConfig['port']
);

if (!$conn) {
    die('Database connection failed: ' . mysqli_connect_error());
}

mysqli_set_charset($conn, 'utf8mb4');

function db_prepare($sql, $types = '', array $params = [])
{
    global $conn;

    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        die('Database prepare failed: ' . mysqli_error($conn));
    }

    if ($types !== '') {
        mysqli_stmt_bind_param($stmt, $types, ...$params);
    }

    if (!mysqli_stmt_execute($stmt)) {
        die('Database query failed: ' . mysqli_stmt_error($stmt));
    }

    return $stmt;
}

function db_result($sql, $types = '', array $params = [])
{
    $stmt = db_prepare($sql, $types, $params);
    return mysqli_stmt_get_result($stmt);
}

function db_one($sql, $types = '', array $params = [])
{
    $result = db_result($sql, $types, $params);
    return mysqli_fetch_assoc($result) ?: null;
}

function db_value($sql, $types = '', array $params = [])
{
    $row = db_one($sql, $types, $params);
    if (!$row) {
        return null;
    }

    return array_values($row)[0] ?? null;
}
