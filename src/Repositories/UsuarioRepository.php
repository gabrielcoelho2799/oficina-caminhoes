<?php
// src/Repositories/UsuarioRepository.php

class UsuarioRepository
{
    private PDO $pdo;

    public function __construct()
    {
        $this->pdo = Database::getConnection();
    }

    // Busca o usuário pelo e-mail, incluindo o hash da senha (usado só na verificação)
    public function buscarPorEmail(string $email): ?array
    {
        $stmt = $this->pdo->prepare(
            'SELECT id, nome, email, senha_hash, perfil, ativo
             FROM usuarios
             WHERE email = :email'
        );
        $stmt->execute([':email' => $email]);

        return $stmt->fetch() ?: null;
    }

    // Cria um usuário com a senha já convertida em hash
    public function criar(string $nome, string $email, string $senha, string $perfil): int
    {
        $stmt = $this->pdo->prepare(
            'INSERT INTO usuarios (nome, email, senha_hash, perfil)
             VALUES (:nome, :email, :senha_hash, :perfil)'
        );
        $stmt->execute([
            ':nome'       => $nome,
            ':email'      => $email,
            ':senha_hash' => password_hash($senha, PASSWORD_DEFAULT),
            ':perfil'     => $perfil,
        ]);

        return (int) $this->pdo->lastInsertId();
    }
}