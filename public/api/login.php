<?php
// public/api/login.php
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';
require_once __DIR__ . '/../../src/Core/Auth.php';
require_once __DIR__ . '/../../src/Repositories/UsuarioRepository.php';
require_once __DIR__ . '/../../src/Services/AuthService.php';

try {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        Response::erro('Método não permitido.', 405);
    }

    $entrada = json_decode(file_get_contents('php://input'), true);
    if (!is_array($entrada)) {
        Response::erro('Corpo da requisição inválido. Envie JSON.', 400);
    }

    $email = is_string($entrada['email'] ?? null) ? trim($entrada['email']) : '';
    $senha = is_string($entrada['senha'] ?? null) ? $entrada['senha'] : '';

    if ($email === '' || $senha === '') {
        Response::erro('Informe e-mail e senha.', 422);
    }

    Auth::iniciarSessao();
    $service = new AuthService();
    Response::sucesso($service->login($email, $senha));
} catch (InvalidArgumentException $e) {
    // Credenciais inválidas ou usuário desativado
    Response::erro($e->getMessage(), 401);
} catch (PDOException $e) {
    Response::erro('Falha ao acessar o banco de dados.', 500);
}