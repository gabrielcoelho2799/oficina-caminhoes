<?php
// src/Core/Database.php
// Cria uma única conexão PDO e a reutiliza em toda a requisição.

class Database
{
    private static ?PDO $conexao = null;

    public static function getConnection(): PDO
    {
        if (self::$conexao === null) {
            $config = require __DIR__ . '/../config/database.php';

            $dsn = "mysql:host={$config['host']};dbname={$config['dbname']};charset={$config['charset']}";

            $opcoes = [
                // Lança exceção em caso de erro, em vez de falhar em silêncio
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                // Retorna arrays associativos (ex.: $linha['placa'])
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                // Usa prepared statements reais do MySQL, mais seguros contra SQL Injection
                PDO::ATTR_EMULATE_PREPARES   => false,
            ];

            self::$conexao = new PDO($dsn, $config['user'], $config['password'], $opcoes);
        }

        return self::$conexao;
    }
}