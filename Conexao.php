<?php

class Conexao {
    private static ?PDO $conexao = null;

    public static function getConnection(): PDO
    {
        if (self::$conexao !== null) {
            return self::$conexao;
        }

        $host = "localhost";
        $dbname = "petcare";
        $user = "root";
        $pass = "";
        $port = "3306";

        $dsn = "mysql:host={$host};port={$port};dbname={$dbname};charset=utf8mb4";

        try {
            self::$conexao = new PDO($dsn, $user, $pass, [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]);
        } catch (PDOException $e) {
            responder(['detail' => 'Não foi possível conectar ao banco de dados'], 500);
        }

        return self::$conexao;
    }

}
