<?php
// public/api/ordens.php
require_once __DIR__ . '/../../src/Core/Auth.php';
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Validator.php';
require_once __DIR__ . '/../../src/Core/ConflitoException.php';
require_once __DIR__ . '/../../src/Repositories/CaminhaoRepository.php';
require_once __DIR__ . '/../../src/Repositories/OrdemRepository.php';
require_once __DIR__ . '/../../src/Services/OrdemService.php';

// Lê o corpo JSON. Usado em POST, PUT e DELETE.
function lerCorpo(): array
{
    $entrada = json_decode(file_get_contents('php://input'), true);
    if (!is_array($entrada)) {
        Response::erro('Corpo da requisição inválido. Envie JSON.', 400);
    }
    return $entrada;
}

// Confere o número da OS e a versão lida pelo cliente
function identificarOS(array $entrada): array
{
    $numero = is_string($entrada['numero'] ?? null) ? trim($entrada['numero']) : '';
    $versao = filter_var($entrada['versao'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);

    if ($numero === '' || $versao === false) {
        Response::erro('Número da OS e versão são obrigatórios.', 422);
    }

    return [$numero, $versao];
}

try {
    Auth::exigirLogin();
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
        $entrada = lerCorpo();

        $erros = Validator::ordem($entrada);
        if (!empty($erros)) {
            Response::erro(implode(' ', $erros), 422);
        }

        $service = new OrdemService();
        Response::sucesso($service->abrir($entrada), 201);
    }

    // PUT: altera o status ou substitui os itens de uma OS
    if ($metodo === 'PUT') {
        $entrada = lerCorpo();
        [$numero, $versao] = identificarOS($entrada);

        $service = new OrdemService();
        $acao = $entrada['acao'] ?? '';

        if ($acao === 'status') {
            $statusValidos = ['aberta', 'em_andamento', 'aguardando_peca', 'concluida', 'cancelada'];
            $status = $entrada['status'] ?? '';
            if (!in_array($status, $statusValidos, true)) {
                Response::erro('Status inválido.', 422);
            }
            Response::sucesso($service->alterarStatus($numero, $status, $versao));
        }

        if ($acao === 'itens') {
            $erros = Validator::itens($entrada['itens'] ?? []);
            if (!empty($erros)) {
                Response::erro(implode(' ', $erros), 422);
            }
            Response::sucesso($service->editarItens($numero, $entrada['itens'], $versao));
        }

        Response::erro('Ação inválida. Use "status" ou "itens".', 422);
    }

    // DELETE: exclui uma OS (somente abertas ou canceladas)
    if ($metodo === 'DELETE') {
        $entrada = lerCorpo();
        [$numero, $versao] = identificarOS($entrada);

        $service = new OrdemService();
        $service->excluir($numero, $versao);

        Response::sucesso(['excluida' => true]);
    }

    Response::erro('Método não permitido.', 405);
} catch (ConflitoException $e) {
    // 409: a OS foi alterada por outra pessoa após a leitura
    Response::erro($e->getMessage(), 409);
} catch (InvalidArgumentException $e) {
    // 422: a requisição viola uma regra de negócio
    Response::erro($e->getMessage(), 422);
} catch (PDOException $e) {
    Response::erro('Falha ao acessar o banco de dados.', 500);
}