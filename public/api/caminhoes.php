<?php
// public/api/caminhoes.php
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Validator.php';
require_once __DIR__ . '/../../src/Core/Auth.php';
require_once __DIR__ . '/../../src/Repositories/CaminhaoRepository.php';

try {
    $repo = new CaminhaoRepository();

    // GET: consulta. Qualquer usuário logado.
    if ($_SERVER['REQUEST_METHOD'] === 'GET') {
        Auth::exigirLogin();
        Response::sucesso($repo->listar());
    }

    // POST: cadastro. Só a recepção.
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        Auth::exigirPerfil('recepcao');

        $entrada = json_decode(file_get_contents('php://input'), true);
        if (!is_array($entrada)) {
            Response::erro('Corpo da requisição inválido. Envie JSON.', 400);
        }

        $erros = Validator::caminhao($entrada);
        if (!empty($erros)) {
            Response::erro(implode(' ', $erros), 422);
        }

        $dados = Validator::normalizar($entrada);

        try {
            $id = $repo->criar($dados);
        } catch (PDOException $e) {
            // 1062 = placa já cadastrada
            if (($e->errorInfo[1] ?? null) === 1062) {
                Response::erro('Já existe um caminhão cadastrado com esta placa.', 409);
            }
            throw $e;
        }

        Response::sucesso(['id' => $id], 201);
    }

    Response::erro('Método não permitido.', 405);
} catch (PDOException $e) {
    Response::erro('Falha ao acessar o banco de dados.', 500);
}