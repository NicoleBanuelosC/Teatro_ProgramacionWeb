<?php
// Conexión a Clever Cloud 

class Database {
    private static $instance = null;
    private $pdo;

    private function __construct() {
        // credenciales de clever claude
        $host = 'b4dqs5u4w0qaorprvtqj-mysql.services.clever-cloud.com';
        $db   = 'b4dqs5u4w0qaorprvtqj';
        $user = 'uk7ih1z1cd36bcdb';
        $pass = 'oQJmzHz69B4BewtfCiUU';
        $port = '3306';
        $charset = 'utf8mb4';

        $dsn = "mysql:host=$host;port=$port;dbname=$db;charset=$charset";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];

        try {
            $this->pdo = new PDO($dsn, $user, $pass, $options);
        } catch (PDOException $e) {
            throw new PDOException($e->getMessage(), (int)$e->getCode());
        }//try-catch
    }//contructor

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }//if
        return self::$instance->pdo;
    }
}