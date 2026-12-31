<?php

function credentials(): array
{
    $host = getenv("DB_HOST");
    $port = getenv("DB_PORT");
    $dbName = getenv("DB_NAME");
    $user = getenv("DB_USER");
    $password = getenv("DB_PASS");

    if (!$host || !$port || !$dbName || !$user || $password === false) {
        die("Missing database configuration.");
    }

    return [
        "host" => $host,
        "port" => $port,
        "dbName" => $dbName,
        "user" => $user,
        "password" => $password,
    ];
}
