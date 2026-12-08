<?php
// public/api/sessao.php
// Informa o usuário logado. A tela usa esta resposta para decidir quais botões mostrar.
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Auth.php';

if ($_SERVER['REQUEST_METHOD'] !== 'GET') {
    Response::erro('Método não permitido.', 405);
}

$usuario = Auth::usuario();
if ($usuario === null) {
    Response::erro('Não autenticado.', 401);
}

Response::sucesso($usuario);