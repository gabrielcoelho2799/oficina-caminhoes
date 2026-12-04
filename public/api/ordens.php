<?php
// public/api/ordens.php
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Validator.php';
require_once __DIR__ . '/../../src/Repositories/CaminhaoRepository.php';
require_once __DIR__ . '/../../src/Repositories/OrdemRepository.php';
require_once __DIR__ . '/../../src/Services/OrdemService.php';

try {
    $metodo = $_SERVER['REQUEST_METHOD'];

    // GET: lista as OS, com filtros opcionais na URL
    if ($metodo === 'GET') {
        $filtros = array_map(fn($valor) => is_string($valor) ? trim($valor) : '', $_GET);

        $erros = Validator::filtrosOrdem($filtros);
        if (!empty($erros)) {
            Response::erro(implode(' ', $erros), 422);
        }

        $service = new OrdemService();
        Response::sucesso($service->listar($filtros));
    }

    // POST: abre uma nova OS
    if ($metodo === 'POST') {
        $entrada = json_decode(file_get_contents('php://input'), true);
        if (!is_array($entrada)) {
            Response::erro('Corpo da requisição inválido. Envie JSON.', 400);
        }

        $erros = Validator::ordem($entrada);
        if (!empty($erros)) {
            Response::erro(implode(' ', $erros), 422);
        }

        $service = new OrdemService();
        Response::sucesso($service->abrir($entrada), 201);
    }

    Response::erro('Método não permitido.', 405);
} catch (InvalidArgumentException $e) {
    Response::erro($e->getMessage(), 422);
} catch (PDOException $e) {
    Response::erro('Falha ao acessar o banco de dados.', 500);
}