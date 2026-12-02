<?php
// src/Core/Response.php
// Envia respostas JSON padronizadas para o JavaScript.

class Response
{
    public static function json(array $dados, int $status = 200): void
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode($dados, JSON_UNESCAPED_UNICODE);
        exit;
    }

    public static function sucesso($dados = null, int $status = 200): void
    {
        self::json(['ok' => true, 'dados' => $dados], $status);
    }

    public static function erro(string $mensagem, int $status = 400): void
    {
        self::json(['ok' => false, 'erro' => $mensagem], $status);
    }
}