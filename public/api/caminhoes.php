<?php
// public/api/caminhoes.php
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Repositories/CaminhaoRepository.php';

try {
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        $repo = new CaminhaoRepository();
        Response::sucesso($repo->listar());
    }

    Response::erro('Método não permitido.', 405);
} catch (PDOException $e) {
    Response::erro('Falha ao acessar o banco de dados.', 500);
}