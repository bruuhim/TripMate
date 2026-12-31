<?php

require_once __DIR__ . "/../config/config.php";

class Database
{
    private static $instance = null;
    private $pdo;

    private function __construct()
    {
        $config = credentials();
        $host = $config["host"];
        $port = $config["port"];
        $dbName = $config["dbName"];
        $user = $config["user"];
        $password = $config["password"];

        try {
            $address = "pgsql:host=$host;port=$port;dbname=$dbName";
            $this->pdo = new PDO($address, $user, $password);

            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->pdo->setAttribute(
                PDO::ATTR_DEFAULT_FETCH_MODE,
                PDO::FETCH_ASSOC,
            );
            $this->pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
        } catch (PDOException $error) {
            die("Database connection error.");
        }
    }

    public static function getInstance(): Database
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection(): PDO
    {
        return $this->pdo;
    }
}
