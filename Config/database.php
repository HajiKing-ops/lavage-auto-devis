<?php

// These values identify the database on this local XAMPP installation.
$host = 'localhost';
$port = 3306;
$database = 'lavageauto';

// The local XAMPP root account has an empty password for this exercise.
$username = 'root';
$password = '';

// The DSN tells PDO where to connect and uses UTF-8 for French text and other characters.
$dsn = "mysql:host=$host;port=$port;dbname=$database;charset=utf8mb4";

// Keep the server's SQL rules and add strict mode for this connection only.
// Strict mode rejects invalid values on transactional tables instead of silently adjusting them.
$strictMode = "SET SESSION sql_mode = CONCAT_WS(',', NULLIF(@@sql_mode, ''), 'STRICT_TRANS_TABLES')";

try {
    // Open one connection. Controllers can pass $pdo to the models that need it.
    $pdo = new PDO($dsn, $username, $password, [
        // PDO throws an exception when a database operation fails.
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,

        // Each result row uses column names as array keys.
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,

        // MariaDB prepares queries so it receives bound values separately from the SQL.
        PDO::ATTR_EMULATE_PREPARES => false,

        // Apply strict mode as soon as the connection opens.
        PDO::MYSQL_ATTR_INIT_COMMAND => $strictMode,
    ]);
} catch (PDOException $error) {
    // Log the error code for troubleshooting and keep the full database message private.
    error_log('Lavage Auto database connection failed. PDO code: ' . $error->getCode());

    // Send a generic error and stop so the page cannot use an unavailable connection.
    http_response_code(500);
    echo 'La base de données est indisponible. Veuillez réessayer plus tard.';
    exit(1);
}
