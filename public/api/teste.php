<?php
// public/api/teste.php (temporário)
require_once __DIR__ . '/../../src/Core/Database.php';
require_once __DIR__ . '/../../src/Core/Response.php';

try {
    $pdo = Database::getConnection();
    $stmt = $pdo->query('SELECT id, placa, marca, modelo FROM caminhoes');
    Response::sucesso($stmt->fetchAll());
} catch (PDOException $e) {
    // Não mostramos o erro real ao usuário; ele pode conter dados sensíveis
    Response::erro('Falha na conexão com o banco.', 500);
}