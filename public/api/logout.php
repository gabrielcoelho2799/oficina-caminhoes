<?php
// public/api/logout.php
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    Response::erro('Método não permitido.', 405);
}

Auth::encerrar();
Response::sucesso(['saiu' => true]);