<?php

namespace App;

use PDO;

class Database
{
    public static function connect(): PDO
    {
        $host = 'db';
        $dbname = 'seminariophp';
        $username = 'seminariophp';
        $password = 'seminariophp';

        $dsn = "mysql:host=$host;dbname=$dbname;charset=utf8mb4";

        return new PDO($dsn, $username, $password, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]);
    }
}