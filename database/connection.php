<?php
// ============================================================
// connection.php: opens the PostgreSQL connection using PDO.
// ============================================================

// Always returns the same connection during a single page request.
function getDbConnection()
{
    // "static": the variable keeps its value between function calls.
    static $pdo = null;

    if ($pdo !== null) {
        return $pdo;
    }

    // Credentials come from the .env file, never from the code.
    $host = getenv('DB_HOST');
    $port = getenv('DB_PORT');
    $dbName = getenv('DB_NAME');
    $user = getenv('DB_USER');
    $password = getenv('DB_PASS');

    if (!$host || !$port || !$dbName || !$user || $password === false) {
        die('Missing database configuration.');
    }

    try {
        $address = "pgsql:host=$host;port=$port;dbname=$dbName";
        $pdo = new PDO($address, $user, $password);

        // Throw an exception whenever a SQL error occurs.
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        // Fetch each row as an associative array: $row['title'].
        $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);

        return $pdo;
    } catch (PDOException $error) {
        die('Database connection error.');
    }
}
